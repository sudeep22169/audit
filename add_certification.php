<?php
// add_certification.php

// — Authentication & DB —
include '../authcheck.php';
include '../includes/db.php';

// — Enable exceptions & error display for debugging —
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
ini_set('display_errors', 1);
error_reporting(E_ALL);

// — Only allow POST —
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Method Not Allowed']);
    exit;
}

// === 1) COLLECT FORM DATA ===
$customerID           = $_POST['customer_id']           ?? null;
$scopeExclusion       = $_POST['exclusions']       ?? null;
$certificationDataJ   = $_POST['certificationData']     ?? '';
$designIncluded       = $_POST['design_included']       ?? null;
$processDetails       = $_POST['process_details']       ?? null;
$totalEmployees       = $_POST['total_emp']             ?? null;
$employeesUnderScope  = $_POST['scope_emp']             ?? null;
$additionalShifts     = $_POST['add_shifts']            ?? null;
$shiftsCount          = $_POST['shifts_count']          ?? null;
$isTransfer           = $_POST['transfer']              ?? null;
$previousCBEmail      = $_POST['email_preCB']           ?? null;
$auditLanguage        = $_POST['audit_lang']            ?? 'English';
$interpreterNeeded    = $_POST['interpreter']           ?? null;
$auditDateStart       = $_POST['req_audit_date']        ?? null;
$auditDateEnd         = $_POST['req_audit_date2']       ?? null;

// Certification types (multi-select)
$certTypes           = $_POST['cert_type'] ?? [];
$certificationType   = is_array($certTypes)
    ? implode(',', $certTypes)
    : $certTypes;

// Questionnaire fields
$consultancy           = $_POST['consultancy']            ?? null;
$certificationActivity = $_POST['certification_activity'] ?? null;
$outsourcedProcesses    = $_POST['outsourced_processes']   ?? null;
$technicalResources     = $_POST['technical_resources']    ?? null;
$designResponsibility   = $_POST['design_responsibility']  ?? null;
$seasonalIssues         = $_POST['seasonal_issues']        ?? null;
$legalRegulations       = $_POST['legal_regulations']      ?? null;
$functions              = $_POST['functions']              ?? null;

// === 2) DECODE dynamic JSON data ===
$decodedCertificationData = json_decode($certificationDataJ, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'success'=>false,
        'message'=>'Invalid certificationData JSON: '.json_last_error_msg()
    ]);
    exit;
}

// — Basic validation —
if (empty($customerID) || empty($decodedCertificationData) || empty($certificationType)) {
    echo json_encode([
        'success'=>false,
        'message'=>'Missing required fields: customer_id, certificationData, or cert_type'
    ]);
    exit;
}

// === 3) START TRANSACTION ===
$conn->begin_transaction();

try {
    // — Prepare JSON blob as a variable (must pass a variable to bind_param) —
    $certDataJson = json_encode($decodedCertificationData);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('CertificationData JSON encode error: '.json_last_error_msg());
    }

    // === 4) INSERT INTO certifications ===
    $insertCertSql = "
        INSERT INTO certifications (
            CustomerID,
            CertificationType,
            CertificationData,
            ScopeExclusion,
            DesignIncluded,
            ProcessDetails,
            TotalEmployees,
            EmployeesUnderScope,
            AdditionalShifts,
            ShiftsCount,
            IsTransfer,
            PreviousCBEmail,
            AuditLanguage,
            InterpreterNeeded,
            AuditDateStart,
            AuditDateEnd
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $stmt = $conn->prepare($insertCertSql);
    $stmt->bind_param(
        'isssisiiiiississ',
        $customerID,           // i
        $certificationType,    // s
        $certDataJson,         // s
        $scopeExclusion,       // s
        $designIncluded,       // i
        $processDetails,       // s
        $totalEmployees,       // i
        $employeesUnderScope,  // i
        $additionalShifts,     // i
        $shiftsCount,          // i
        $isTransfer,           // i
        $previousCBEmail,      // s
        $auditLanguage,        // s
        $interpreterNeeded,    // i
        $auditDateStart,       // s
        $auditDateEnd          // s
    );
    $stmt->execute();
    $certificationID = $stmt->insert_id;
    $stmt->close();

    // === 5) INSERT INTO certification_employees ===
    if (!empty($_POST['orgunit']) && !empty($_POST['employees'])) {
        $empSql  = "
            INSERT INTO certification_employees
                (CertificationID, OrganizationUnit, EmployeesCount)
            VALUES (?, ?, ?)
        ";
        $empStmt = $conn->prepare($empSql);
        foreach ($_POST['orgunit'] as $idx => $orgUnit) {
            $count = $_POST['employees'][$idx] ?? null;
            if ($orgUnit !== '' && $count !== null) {
                $empStmt->bind_param('isi', $certificationID, $orgUnit, $count);
                $empStmt->execute();
            }
        }
        $empStmt->close();
    }

    // === 6) INSERT INTO questionnaire ===
    $qSql = "
        INSERT INTO questionnaire (
            CertificationID,
            Consultancy,
            CertificationActivity,
            OutsourcedProcesses,
            TechnicalResources,
            DesignResponsibility,
            SeasonalIssues,
            LegalRegulations,
            Functions
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $qStmt = $conn->prepare($qSql);
    $qStmt->bind_param(
        'issssssss',
        $certificationID,
        $consultancy,
        $certificationActivity,
        $outsourcedProcesses,
        $technicalResources,
        $designResponsibility,
        $seasonalIssues,
        $legalRegulations,
        $functions
    );
    $qStmt->execute();
    $qStmt->close();

    // === 7) Auto‐seed SOA controls for ISO 27001 ===
    foreach ($certTypes as $typeId) {
        // 7a) look up audit name
        $tStmt = $conn->prepare("SELECT name FROM audits_v2 WHERE id = ?");
        $tStmt->bind_param('i', $typeId);
        $tStmt->execute();
        $tStmt->store_result();               // <<< buffer the result set
        $tStmt->bind_result($tName);

        if ($tStmt->fetch() && stripos($tName, '27001') !== false) {
            // 7b) iterate master controls
            $mStmt = $conn->prepare("SELECT id FROM soa_master_controls");
            $mStmt->execute();
            $mStmt->store_result();           // <<< buffer this result too
            $mStmt->bind_result($masterId);

            $iStmt = $conn->prepare("
                INSERT INTO soa_controls
                    (certification_id, master_control_id, applicable, verified, compliant, ofi, comments)
                VALUES (?, ?, 'YES', TRUE, 'YES', FALSE, NULL)
            ");
            while ($mStmt->fetch()) {
                $iStmt->bind_param('ii', $certificationID, $masterId);
                $iStmt->execute();
            }
            $iStmt->close();
            $mStmt->free_result();
            $mStmt->close();
        }

        $tStmt->free_result();
        $tStmt->close();
    }

    // === 8) INSERT INTO customer_audit_metadata ===
    $meta = [
        'reportNumber'      => $_POST['reportNumber']   ?? null,
        'siteAuditType'     => $_POST['siteAuditType']  ?? null,
        'siteAddresses'     => $_POST['site_addresses'] ?? [],
        'customerPersonnel' => [],
        'antsCorpPersonnel' => []
    ];
    // collect personnel...
    if (!empty($_POST['person_name'])) {
        foreach ($_POST['person_name'] as $i => $name) {
            $meta['customerPersonnel'][] = [
                'name'  => $name,
                'title' => $_POST['person_title'][$i] ?? '',
                'email' => $_POST['person_email'][$i] ?? '',
                'phone' => $_POST['person_phone'][$i] ?? ''
            ];
        }
    }
    if (!empty($_POST['consultant_name'])) {
        foreach ($_POST['consultant_name'] as $i => $name) {
            $meta['antsCorpPersonnel'][] = [
                'name'  => $name,
                'title' => $_POST['consultant_title'][$i] ?? '',
                'email' => $_POST['consultant_email'][$i] ?? ''
            ];
        }
    }
    $metaJson = json_encode($meta);
    $mSql = "
        INSERT INTO customer_audit_metadata
            (certification_id, metadata)
        VALUES (?, ?)
    ";
    $mStmt = $conn->prepare($mSql);
    $mStmt->bind_param('is', $certificationID, $metaJson);
    $mStmt->execute();
    $mStmt->close();

    // === 9) COMMIT ===
    $conn->commit();
    echo json_encode(['success'=>true,'message'=>'Certification added successfully!']);

} catch (Exception $e) {
    // attempt rollback safely
    try {
        $conn->rollback();
    } catch (mysqli_sql_exception $rollbackEx) {
        // ignore “commands out of sync” on rollback
    }
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
} finally {
    $conn->close();
}
?>
