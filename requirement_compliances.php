<?php
    include '../authcheck.php';
    // require_once '../includes/session_config.php';
    require_once '../includes/db.php';
    $allowedRoles = [1, 2, 3, 4]; // Allowed roles for this page
    checkAccess($allowedRoles);
    $certificationID = $_GET["id"] ?? null;
    
    
    // Get logged-in user ID and role
    $user_id = $_SESSION['user_id'];
    $role_id = 1;
    
    // ✅ Security Check: Ensure User Has Access to the Certification
    if ($role_id != 1) { // If not an admin, check assignment
        $accessQuery = $conn->prepare("
            SELECT 1 FROM certification_assignments 
            WHERE certification_id = ? AND user_id = ?
        ");
        $accessQuery->bind_param("ii", $certificationID, $user_id);
        $accessQuery->execute();
        $accessResult = $accessQuery->get_result();
    
        if ($accessResult->num_rows === 0) {
            // 🚫 Unauthorized access
           header("Location: ".BASE_URL."/unauthorized.php");
            exit();
        }
    }
    
    // Fetch Notes Data
    $notesQuery = "
        SELECT notes 
        FROM certifications 
        WHERE CertificationID = ?
    ";
    $notesStmt = $conn->prepare($notesQuery);
    $notesStmt->bind_param("i", $certificationID);
    $notesStmt->execute();
    $notesResult = $notesStmt->get_result();
    $notesRow = $notesResult->fetch_assoc();
    $notesData = (!empty($notesRow["notes"])) ? json_decode($notesRow["notes"], true) : [];
    $certTypeQuery =
        "SELECT CertificationType FROM certifications WHERE CertificationID = ?";
    $certTypeStmt = $conn->prepare($certTypeQuery);
    $certTypeStmt->bind_param("i", $certificationID);
    $certTypeStmt->execute();
    $certTypeResult = $certTypeStmt->get_result();
    $certRow = $certTypeResult->fetch_assoc();
    $certificationTypesJavasript = explode(",", $certRow["CertificationType"]); // Convert CSV to array
    
    // Fetch the certification types for the static certification ID
    $certTypeQuery = "
           SELECT audits_v2.id, audits_v2.name
           FROM certifications
           JOIN audits_v2 ON FIND_IN_SET(audits_v2.id, certifications.CertificationType)
           WHERE certifications.CertificationID = ?
       ";
    $certTypeStmt = $conn->prepare($certTypeQuery);
    $certTypeStmt->bind_param("i", $certificationID);
    $certTypeStmt->execute();
    $certTypesResult = $certTypeStmt->get_result();
    $certTypes = $certTypesResult->fetch_all(MYSQLI_ASSOC);
    
    // Fetch questions based on certification types
    $questionQuery = "
           SELECT DISTINCT q.id, q.clause_number, q.sub_clause, q.sub_clause_name, q.question_text
           FROM audit_questions_v2 aq
           JOIN questions_v2 q ON aq.question_id = q.id
           WHERE aq.audit_id IN (
               SELECT audits_v2.id
               FROM audits_v2
               JOIN certifications ON FIND_IN_SET(audits_v2.id, certifications.CertificationType)
               WHERE certifications.CertificationID = ?
           )
           ORDER BY q.clause_number, q.sub_clause
       ";
    $questionStmt = $conn->prepare($questionQuery);
    $questionStmt->bind_param("i", $certificationID);
    $questionStmt->execute();
    $questionResult = $questionStmt->get_result();
    
    $questions = [];
    while ($row = $questionResult->fetch_assoc()) {
        $questions[$row["clause_number"]][] = $row;
    }
    
    // Fetch sub-clause screenshots from sub_clause_screenshots table
    $subClauseQuery = "
        SELECT id AS screenshot_question_id, question_id AS sub_clause_id, document_name AS name , config_mode As config_mode ,audit_type_id  As  audit_type_id
        FROM sub_clause_screenshots
        WHERE question_id IN (
            SELECT DISTINCT q.id
            FROM audit_questions_v2 aq
            JOIN questions_v2 q ON aq.question_id = q.id
            WHERE aq.audit_id IN (
                SELECT audits_v2.id
                FROM audits_v2
                JOIN certifications ON FIND_IN_SET(audits_v2.id, certifications.CertificationType)
                WHERE certifications.CertificationID = ?
            )
        )
    ";
    $subClauseStmt = $conn->prepare($subClauseQuery);
    $subClauseStmt->bind_param("i", $certificationID);
    $subClauseStmt->execute();
    $subClauseResult = $subClauseStmt->get_result();
    
    // Process the results into a mapped structure
    $subClauseScreenshots = [];
    while ($row = $subClauseResult->fetch_assoc()) {
        $subClauseScreenshots[] = [
            "screenshot_question_id" => $row["screenshot_question_id"], // `id` column from table
            "sub_clause_id" => $row["sub_clause_id"], // `question_id` column from table
            "name" => $row["name"],
            "config_mode" => $row["config_mode"],
            "audit_type_id" => $row["audit_type_id"], // `document_name` column from table
        ];
    }
    
    $documentQuery = "
           SELECT sub_clause_id, document
           FROM certificationclauseresponse
           WHERE certification_id = ?
       ";
    $documentStmt = $conn->prepare($documentQuery);
    $documentStmt->bind_param("i", $certificationID);
    $documentStmt->execute();
    $documentResult = $documentStmt->get_result();
    
    $documentData = [];
    while ($row = $documentResult->fetch_assoc()) {
        $documentData[$row["sub_clause_id"]] = json_decode($row["document"], true);
    }
    
    $screenshotQuery = "
           SELECT screenshot_question_id, path
           FROM certificationscreenshot
           WHERE certification_id = ?
       ";
    $screenshotStmt = $conn->prepare($screenshotQuery);
    $screenshotStmt->bind_param("i", $certificationID);
    $screenshotStmt->execute();
    $screenshotResult = $screenshotStmt->get_result();
    $screenshotData = [];
    while ($row = $screenshotResult->fetch_assoc()) {
        $screenshotData[$row["screenshot_question_id"]][] = $row["path"];
    }
    ?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <?php include "../includes/header.php"; ?>
        <link rel="stylesheet" href="checklist/style.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    </head>
    <body>
        <div class="d-flex vh-100" style=" height: 1000px;">
            <!-- Sidebar -->
            <div class="sidebar bg-dark text-white p-0 flex-shrink-0" style="width: 250px;">
                <?php include '../includes/sidebar.php'; ?>
            </div>
            <main class="flex-grow-1 p-4 d-flex flex-column overflow-auto">
                <div class="container mt-5">
                    <?php include "menu.php"; ?>
                    <form id="questionsForm" action="save_questions.php" method="POST" enctype="multipart/form-data" novalidate>
                        <!--                 <div style="display: flex; justify-content: flex-end; margin-bottom: 10px;">
                            <button type="submit" class="btn btn-primary" style="margin-bottom: 10px;">Save Answers</button>
                            </div> -->
                        <div class="action-buttons d-flex justify-content-between align-items-center">
                            <!-- Left-Aligned Buttons -->
                            <div class="d-flex gap-2">
                                <button type="button" id="strengthButton" class="btn btn-success strength-btn" data-bs-toggle="modal" data-bs-target="#strengthModal">
                                💪 Strength
                                </button>
                                <button type="button" id="ofiButton" class="btn btn-warning ofi-btn" data-bs-toggle="modal" data-bs-target="#ofiModal">
                                📝 OFI
                                </button>
                                <button type="button" id="obsButton" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#obsModal">
                                OBS
                                </button>
                                <button type="button" id="ncButton" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#ncModal">
                                ❌ Non-Conformities
                                </button>
                                <button type="button" id="soaButton" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#soaModal">
                                📄 SOA
                                </button>
                            </div>
                            <!-- Right-Aligned Buttons -->
                            <div class="d-flex gap-2">
                                <a href="summary.php?certification_id=<?= $certificationID; ?>" 
                                    target="_blank" 
                                    class="btn btn-primary summary-btn">
                                📄 Summary
                                </a>
                                <button type="button" class="btn btn-success preview-btn" id="previewButton">
                                👀 Preview
                                </button>
                                <button type="submit" class="btn btn-primary save-btn">
                                💾 Save
                                </button>
                            </div>
                        </div>
                        <input type="hidden" name="certification_id" value="<?= (
                            $certificationID
                            ) ?>">
                            <?php
// ── Before your HTML, load and map existing nc_data ──
$ncQuery = $conn->prepare("
    SELECT nc_data 
      FROM certifications 
     WHERE CertificationID = ?
");
$ncQuery->bind_param("i", $certificationID);
$ncQuery->execute();
$ncRow = $ncQuery->get_result()->fetch_assoc();

$ncList = !empty($ncRow['nc_data'])
    ? json_decode($ncRow['nc_data'], true)
    : [];

$ncCategoryMap = [];
foreach ($ncList as $item) {
    if (isset($item['clause'], $item['category'])) {
        $ncCategoryMap[$item['clause']] = $item['category'];
    }
}
?>

<?php foreach ($questions as $mainClause => $groupQuestions): ?>
    <div class="main-clause-group">
        <div class="main-clause-header"
             data-bs-toggle="collapse"
             data-bs-target="#clauseGroup_<?= $mainClause ?>"
             aria-expanded="true"
             aria-controls="clauseGroup_<?= $mainClause ?>">
            <span>Clause <?= $mainClause ?></span>
            <i class="fas fa-chevron-down"></i>
        </div>
        <div id="clauseGroup_<?= $mainClause ?>" class="collapse">
            <div class="p-3">
                <?php foreach ($groupQuestions as $question):
                    $clauseKey = $question['sub_clause'];
                    $sel = $ncCategoryMap[$clauseKey] ?? 'Compliant';
                ?>
                <div class="question-card" id="<?= $clauseKey ?>">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 style="color:black" id="<?= $clauseKey ?>">
                                <?= $clauseKey ?>: <?= $question['sub_clause_name'] ?>
                            </h5>
                            <input type="hidden"
                                   name="screenshot_question_id[]"
                                   value="<?= $question['id'] ?>">
                            <p class="text-muted"><?= $question['question_text'] ?></p>
                        </div>
                        <div>
                            <select
                                id="status_<?= $clauseKey ?>"
                                name="status[<?= $clauseKey ?>]"
                                class="form-select form-select-sm"
                                style="width: 160px;"
                            >
                                <option value="Compliant"
                                    <?= $sel === 'Compliant' ? 'selected' : '' ?>>
                                    Compliant
                                </option>
                                <option value="Major NC"
                                    <?= $sel === 'Major NC' ? 'selected' : '' ?>>
                                    Major NC
                                </option>
                                <option value="Minor NC"
                                    <?= $sel === 'Minor NC' ? 'selected' : '' ?>>
                                    Minor NC
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <label for="documents_<?= $question["id"] ?>" class="form-label">
                            Where is Clause <?= $question["clause_number"] ?> Documented?
                        </label>
                        <div id="documents_<?= $question["id"] ?>">
                            <?php if (!empty($documentData[$question["id"]])): ?>
                                <?php foreach ($documentData[$question["id"]] as $doc): ?>
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <input type="text"
                                               name="documents[<?= $question["id"] ?>][name][]"
                                               class="form-control"
                                               value="<?= $doc['name'] ?? '' ?>"
                                               placeholder="Document Name">
                                    </div>
                                    <div class="col-md-4">
                                        <input type="text"
                                               name="documents[<?= $question["id"] ?>][version][]"
                                               class="form-control"
                                               value="<?= $doc['version'] ?? '' ?>"
                                               placeholder="Version #">
                                    </div>
                                    <div class="col-md-4">
                                        <input type="date"
                                               name="documents[<?= $question["id"] ?>][date][]"
                                               class="form-control datepicker"
                                               value="<?= $doc['date'] ?? '' ?>">
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <input type="text"
                                               name="documents[<?= $question["id"] ?>][name][]"
                                               class="form-control"
                                               placeholder="Document Name">
                                    </div>
                                    <div class="col-md-4">
                                        <input type="text"
                                               name="documents[<?= $question["id"] ?>][version][]"
                                               class="form-control"
                                               placeholder="Version #">
                                    </div>
                                    <div class="col-md-4">
                                        <input type="date"
                                               name="documents[<?= $question["id"] ?>][date][]"
                                               class="form-control">
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <button type="button"
                                class="btn btn-secondary add-document-btn"
                                data-target="<?= $question["id"] ?>">
                            Add Another Document
                        </button>
                        <button type="button"
                                class="btn btn-primary upload-screenshot-btn"
                                data-bs-toggle="modal"
                                data-bs-target="#screenshotModal_<?= $question["id"] ?>">
                            Upload Screenshot
                        </button>
                        <?php $noteExists = !empty($notesData[$question["id"]]); ?>
                        <button type="button"
                                class="btn btn-secondary notes-btn float-end"
                                data-bs-toggle="modal"
                                data-bs-target="#notesModal_<?= $question["id"] ?>"
                                data-question-id="<?= $question["id"] ?>">
                            <?= $noteExists ? '✅ Notes' : '📝 Notes' ?>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>

                        
                    </form>
                </div>
            </main>
        </div>
        <!-- Screenshot Modals -->
        <!-- Screenshot Modals -->
        <?php foreach ($questions as $groupQuestions): ?>
        <?php foreach ($groupQuestions as $question): ?>
        <div class="modal fade" id="screenshotModal_<?= $question["id"] ?>" tabindex="-1" aria-labelledby="screenshotModalLabel_<?= $question["id"] ?>" aria-hidden="true">
            <div class="modal-dialog modal-xl" style="max-width: 70%; max-height: 90%;">
                <div class="modal-content" style="max-height: 85vh; overflow-y: auto;">
                    <div class="modal-header">
                        <h5 class="modal-title" id="screenshotModalLabel_<?= $question["id"] ?>">
                            Paste Screenshots for Sub-Clause <?= ($question["sub_clause"]) ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <?php if (!empty($subClauseScreenshots)): ?>
                        <?php foreach ($subClauseScreenshots as $screenshot): ?>
                        <?php if ($screenshot['sub_clause_id'] == $question['id']): ?>
                        <?php 
                            // Debugging output (remove later)
                            // echo "<pre>";
                            // var_dump($screenshot);
                            
                            // Default flag to determine if paste area should be displayed
                            $displayPasteArea = false;
                            
                            if ($screenshot["config_mode"] == "AuditBased") {
                                // Get audit_type_id
                                $auditTypeId = $screenshot["audit_type_id"];
                            
                                // Fetch CertificationType for the current certification
                                $certTypeQuery = "SELECT CertificationType FROM certifications WHERE CertificationID = ?";
                                $certTypeStmt = $conn->prepare($certTypeQuery);
                                $certTypeStmt->bind_param("i", $certificationID);
                                $certTypeStmt->execute();
                                $certTypeResult = $certTypeStmt->get_result();
                                $certRow = $certTypeResult->fetch_assoc();
                            
                                if ($certRow) {
                                    $certificationTypes = explode(',', $certRow["CertificationType"]); // Convert CSV to array
                                    if (in_array($auditTypeId, $certificationTypes)) {
                                        $displayPasteArea = true; // Display paste area only if audit_type_id exists in CertificationType
                                    }
                                }
                            } else {
                                // If config_mode is NOT "AuditBased", display the paste area by default
                                $displayPasteArea = true;
                            }
                            
                            // Render HTML only if the paste area should be displayed
                            if ($displayPasteArea): 
                            ?>
                        <div style="margin-bottom: 15px;">
                            <h6 style="margin-bottom: 10px; font-weight: bold;">
                                <?= htmlspecialchars($screenshot["name"]) ?>
                            </h6>
                            <input type="hidden" name="screenshot_question_id[<?= $screenshot['sub_clause_id'] ?>][<?= $screenshot['screenshot_question_id'] ?>]" value="">
                            <div class="paste-area" contenteditable="true" data-id="[<?= $screenshot['sub_clause_id'] ?>][<?= $screenshot['screenshot_question_id'] ?>]" style="border: 2px dashed #007bff; padding: 15px; border-radius: 8px; display: flex; flex-wrap: wrap; gap: 10px;">
                                <?php if (!empty($screenshotData[$screenshot["screenshot_question_id"]])): ?>
                                <?php foreach ($screenshotData[$screenshot["screenshot_question_id"]] as $screenshotPath): ?>
                                <div class="image-container" style="position: relative; display: inline-block;">
                                    <img src="<?= htmlspecialchars($screenshotPath) ?>" alt="Screenshot" class="screenshot-image" style="max-width: 100%; max-height: 100%; min-height:100%; border-radius: 8px;">
                                    <!-- DELETE Button -->
                                    <button type="button" class="delete-image-btn" 
                                        data-image="<?= htmlspecialchars($screenshotPath) ?>" 
                                        style="position: absolute; top: 5px; right: 5px; color: white; border: none; cursor: pointer; font-size: 14px; border-radius: 50%; width: 24px; height: 24px;">
                                    ❌
                                    </button>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <!-- Hidden input to store deleted images -->
                            <input type="hidden" name="deleted_images" id="deletedImages_<?= $screenshot['screenshot_question_id'] ?>" value="">
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div style="margin-bottom: 15px;">
                            <h6 style="margin-bottom: 10px; font-weight: bold;">No screenshots available for this sub-clause. You can paste here.</h6>
                            <input type="hidden" name="sub_clause_id[<?= $question['id'] ?>]" value="<?= ($question["id"]) ?>">
                            <input type="hidden" name="screenshot_question_id[<?= $question['id'] ?>]" value="<?= ($question["id"]) ?>">
                            <button type="button" class="btn btn-danger btn-sm clear-btn" style="margin-bottom: 10px;" onclick="clearPasteArea(this)">Clear</button>
                            <div class="paste-area" contenteditable="true" data-id="<?= $question["id"] ?>" style="border: 2px dashed #007bff; padding: 15px; border-radius: 8px;"></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary update-screenshot-btn" 
                            data-clause-id="<?= $question['id'] ?>" 
                            data-certification-id="<?= $certificationID ?>" 
                            data-bs-dismiss="modal">
                        Update
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Notes Modal -->
        <!-- Improved Notes Modal -->
        <!-- Notes Modal -->
        <div class="modal fade" id="notesModal_<?= $question["id"] ?>" tabindex="-1" aria-labelledby="notesModalLabel_<?= $question["id"] ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content" style="border-radius: 12px; box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.2);">
                    <div class="modal-header" style="background-color: #007bff; color: white; border-top-left-radius: 12px; border-top-right-radius: 12px;">
                        <h5 class="modal-title" id="notesModalLabel_<?= $question["id"] ?>">
                            📝 Notes for Sub-Clause <?= ($question["sub_clause"]) ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="padding: 20px;">
                        <textarea class="form-control notes-textarea" 
                            id="notes_<?= $question["id"] ?>" 
                            name="notes[<?= $question["id"] ?>]" 
                            rows="6" 
                            placeholder="Write your notes here..." 
                            style="border: 1px solid #ccc; border-radius: 8px; padding: 12px; font-size: 16px;"><?=
                            htmlspecialchars(trim($notesData[$question["id"]] ?? ''))
                            ?></textarea>
                    </div>
                    <div class="modal-footer" style="justify-content: space-between;">
                        <button type="button" class="btn btn-danger clear-notes-btn" data-target="#notes_<?= $question["id"] ?>">
                        🗑 Clear Notes
                        </button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Save</button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endforeach; ?>
        <!-- Preview Modal -->
        <div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="previewModalLabel">Certification Preview</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="previewContent">
                            <!-- Dynamically Populated Preview Content -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        <!-- OFI Modal -->
        <!-- OFI Modal -->
        <!-- OFI Modal -->
        <div class="modal fade ofi-modal" id="ofiModal" tabindex="-1" aria-labelledby="ofiModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-clipboard-list"></i> Opportunities for Improvement (OFI)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Category</th>
                                    <th>Standard</th>
                                    <th>Clause</th>
                                    <th>Auditor</th>
                                    <th>Findings</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ofiTable"></tbody>
                        </table>
                        <button type="button" class="btn btn-primary" id="addOfiRow">
                        <i class="fas fa-plus"></i> Add Row
                        </button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="saveOfiData">
                        <i class="fas fa-save"></i> Save
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Strength Modal -->
        <div class="modal fade" id="strengthModal" tabindex="-1" aria-labelledby="strengthModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title" id="strengthModalLabel">💪 Strength</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <textarea class="form-control" id="strengthText" rows="15" placeholder="Enter strengths or positive feedback here..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" id="clearStrength">🗑 Clear</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="saveStrength">💾 Save</button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Weakness Modal -->
        <div class="modal fade" id="weaknessModal" tabindex="-1" aria-labelledby="weaknessModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="weaknessModalLabel">⚠️ Weakness</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <textarea class="form-control" id="weaknessText" rows="6" placeholder="Enter weaknesses or areas of improvement..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-danger" id="clearWeakness">🗑 Clear</button>
                        <button type="button" class="btn btn-success" id="saveWeakness">💾 Save</button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Non-Conformities (NC) Modal -->
        <div class="modal fade nc-modal" id="ncModal" tabindex="-1" aria-labelledby="ncModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-exclamation-triangle"></i> Non-Conformities (NC)
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>S.N</th>
                                    <th>Category</th>
                                    <th>Standard</th>
                                    <th>Clause</th>
                                    <th>Auditor</th>
                                    <th>Findings</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ncTable"></tbody>
                        </table>
                        <button type="button" class="btn btn-primary" id="addNCRow">
                        <i class="fas fa-plus"></i> Add Row
                        </button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="saveNCData">
                        <i class="fas fa-save"></i> Save
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- OBS Modal -->
        <div class="modal fade" id="obsModal" tabindex="-1" aria-labelledby="obsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="obsModalLabel">Manage Observations (OBS)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>OBS ID</th>
                                    <th>Standard</th>
                                    <th>Clause</th>
                                    <th>Auditor</th>
                                    <th>Findings</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="obsTableBody">
                                <!-- OBS rows will be dynamically added here -->
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-primary" id="addObsRowBtn">➕ Add Observation</button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="saveObsDataBtn">💾 Save Observations</button>
                    </div>
                </div>
            </div>
        </div>
        <!-- soapopup -->
        <div class="modal fade" id="soaModal" tabindex="-1" aria-labelledby="soaModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">📄 Statement of Applicability (SOA)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="soaTableContainer">
                            <p>Loading SOA data...</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" id="saveSOAData" class="btn btn-primary">💾 Save SOA</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            const certificationID = <?= json_encode($certificationID) ?>;
        </script>
        <script>
            const BASE_URL = "<?php echo BASE_URL; ?>";
        </script>
        <script src="handle_screenshot.js"></script> <!-- Make sure it loads after the HTML elements -->
        <script src="ofi_script.js"></script> <!-- Make sure it loads after the HTML elements -->
        <script src="nc_script.js"></script> <!-- Make sure it loads after the HTML elements -->
        <script src="obs_script.js"></script>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', () => {
                   // Add functionality to dynamically add document fields
                   document.querySelectorAll('.add-document-btn').forEach(button => {
                       button.addEventListener('click', () => {
                           const target = button.getAttribute('data-target'); // Use numeric ID as target
                           const container = document.getElementById(`documents_${target}`); // Match container by ID
                           const index = container.querySelectorAll('.row').length; // Count rows for this ID
               
                           const newRow = document.createElement('div');
                           newRow.classList.add('row', 'mb-3');
                           newRow.innerHTML = `
                               <div class="col-md-4">
                                   <input type="text" name="documents[${target}][name][]" class="form-control" placeholder="Document Name">
                               </div>
                               <div class="col-md-4">
                                   <input type="text" name="documents[${target}][version][]" class="form-control" placeholder="Version #">
                               </div>
                               <div class="col-md-4">
                                   <input type="date" name="documents[${target}][date][]" class="form-control">
                               </div>
                           `;
                           container.appendChild(newRow);
                       });
                   });
               });   
            
            
            // Handle form submission
                      document.getElementById('questionsForm').addEventListener('submit', function (e) {
                          e.preventDefault();
            
                          let isValid = true;
                          document.querySelectorAll('input[required], select[required]').forEach(input => {
                              if (input.offsetParent === null) {
                                  input.removeAttribute('required');
                              } else if (!input.value) {
                                  isValid = false;
                                  input.focus();
                                  toastr.error('Please fill all required fields.');
                                  return false;
                              }
                          });
            
                          if (!isValid) return;
            
                          const formData = new FormData(this);
            
                          // Append pasted images from hidden inputs
                          document.querySelectorAll('.paste-area input[type="hidden"]').forEach(input => {
                              formData.append(input.name, input.value);
                          });
            
                          // ✅ Collect Notes and Append to FormData
                          document.querySelectorAll('.notes-textarea').forEach(textarea => {
                              formData.append(`notes[${textarea.id.replace('notes_', '')}]`, textarea.value);
                          });
            
                          fetch('save_questions.php', {
                              method: 'POST',
                              body: formData,
                          })
                          .then(response => response.json())
                          .then(data => {
                              if (data.success) {
                                  toastr.success(data.message);
                              } else {
                                  toastr.error(data.message);
                              }
                          })
                          .catch(error => {
                              toastr.error('An unexpected error occurred.');
                              console.error(error);
                          });
                      });
            
            
            
            
            document.addEventListener('DOMContentLoaded', function () {
            console.log("JavaScript Loaded: Clear Notes Function Active");
            
            // Handle Clear Notes Button
            document.querySelectorAll('.clear-notes-btn').forEach(button => {
              button.addEventListener('click', function () {
                  const targetSelector = this.getAttribute('data-target'); // Should be like #notes_4
                  console.log("Clear Button Clicked - Target Selector:", targetSelector);
            
                  const notesTextarea = document.querySelector(targetSelector);
                  if (notesTextarea) {
                      console.log("Textarea Found - Clearing Content");
                      notesTextarea.value = ''; // Clear the textarea content
                  } else {
                      console.error("Error: Target Textarea Not Found!", targetSelector);
                  }
              });
            });
            });
            
            document.addEventListener('DOMContentLoaded', () => {
            // A little helper to remove any stray backdrops & restore scrolling
            function cleanupBackdrop() {
            document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = 'auto';
            }
            
            // Strength modal (you already have this)
            const strengthModal = document.getElementById('strengthModal');
            if (strengthModal) {
            strengthModal.addEventListener('hidden.bs.modal', cleanupBackdrop);
            }
            
            // NC modal
            const ncModal = document.getElementById('ncModal');
            if (ncModal) {
            ncModal.addEventListener('hidden.bs.modal', cleanupBackdrop);
            }
            
            // If you have other modals, register them here too:
            ['ofiModal','obsModal','previewModal'].forEach(id => {
            const m = document.getElementById(id);
            if (m) m.addEventListener('hidden.bs.modal', cleanupBackdrop);
            });
            });
            
            document.addEventListener("DOMContentLoaded", function () {
            const strengthText = document.getElementById("strengthText");
            const clearStrengthButton = document.getElementById("clearStrength");
            const saveStrengthButton = document.getElementById("saveStrength");
            
            // ✅ Load saved text if available (from localStorage)
            if (localStorage.getItem("strengthText")) {
              strengthText.value = localStorage.getItem("strengthText");
            }
            
            // ✅ Auto-focus on text area when modal opens
            document.getElementById("strengthModal").addEventListener("shown.bs.modal", function () {
              strengthText.focus();
            });
            
            // ✅ Clear button functionality
            clearStrengthButton.addEventListener("click", function () {
              strengthText.value = "";
              localStorage.removeItem("strengthText"); // Remove saved text
            });
            
            });
            
            
            
            document.addEventListener("DOMContentLoaded", function () {
            const strengthText = document.getElementById("strengthText");
            const clearStrengthButton = document.getElementById("clearStrength");
            const saveStrengthButton = document.getElementById("saveStrength");
            
            // ✅ Load saved text if available (from localStorage)
            if (localStorage.getItem("strengthText")) {
              strengthText.value = localStorage.getItem("strengthText");
            }
            
            // ✅ Auto-focus on text area when modal opens
            document.getElementById("strengthModal").addEventListener("shown.bs.modal", function () {
              strengthText.focus();
            });
            
            // ✅ Clear button functionality
            clearStrengthButton.addEventListener("click", function () {
              strengthText.value = "";
              localStorage.removeItem("strengthText"); // Remove saved text
              toastr.info("🗑 Strength text cleared.");
            });
            
            // ✅ Save Strength (AJAX request)
            saveStrengthButton.addEventListener("click", function () {
              if (!certificationID) {
                  toastr.error("❌ Error: Certification ID is missing.");
                  return;
              }
            
              const strengthData = strengthText.value.trim();
              // if (strengthData === "") {
              //     toastr.warning("⚠️ Please enter Strength text before saving.");
              //     return;
              // }
            
              fetch("save_strength.php", {
                  method: "POST",
                  headers: { "Content-Type": "application/json" },
                  body: JSON.stringify({
                      certification_id: certificationID,
                      strength: strengthData
                  }),
              })
              .then(response => response.json())
              .then(data => {
                  if (data.success) {
                      localStorage.setItem("strengthText", strengthData);
                      toastr.success(data.message);
                  } else {
                      toastr.error(data.message);
                  }
              })
              .catch(error => {
                  console.error("❌ Error saving Strength:", error);
                  toastr.error("❌ Failed to save Strength.");
              });
            });
            });
            
            document.addEventListener("DOMContentLoaded", function () {
            const strengthText = document.getElementById("strengthText");
            
            // ✅ Fetch Strength when modal opens
            document.getElementById("strengthButton").addEventListener("click", function () {
              fetch(`fetch_strength.php?id=${certificationID}`)
                  .then(response => response.json())
                  .then(data => {
                      if (data.success && data.strength) {
                          strengthText.value = data.strength;
                      } else {
                          strengthText.value = ""; // Clear if no data
                      }
                  })
                  .catch(error => console.error("❌ Error fetching Strength data:", error));
            
              let strengthModal = new bootstrap.Modal(document.getElementById("strengthModal"));
              strengthModal.show();
            });
            });
            
            document.addEventListener("DOMContentLoaded", function () {
            const strengthModal = document.getElementById("strengthModal");
            
            // ✅ Remove leftover modal backdrop when the modal is hidden
            strengthModal.addEventListener("hidden.bs.modal", function () {
              document.querySelectorAll(".modal-backdrop").forEach(el => el.remove());
              document.body.classList.remove("modal-open");
              document.body.style.overflow = "auto"; // Restore scrolling
            });
            });
            
            // ✅ Click-to-jump logic from Preview Modal to Clause
            
            document.addEventListener("DOMContentLoaded", function () {
            let previouslyOpenedClause = null;
            
            document.getElementById("previewContent").addEventListener("click", function (e) {
            const targetCard = e.target.closest(".question-card");
            if (!targetCard) return;
            
            const header = targetCard.querySelector(".question-header");
            if (!header || !header.id) return;
            
            const subClauseId = header.id;
            const modalEl = document.getElementById("previewModal");
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            modalInstance.hide();
            
            setTimeout(() => {
            const questionCard = document.querySelector(`.question-card[id='${subClauseId}']`);
            if (!questionCard) return console.warn("❌ No question card found for:", subClauseId);
            
            const clauseGroup = questionCard.closest(".collapse");
            if (clauseGroup && clauseGroup.classList.contains("collapse")) {
              const bsCollapse = bootstrap.Collapse.getOrCreateInstance(clauseGroup);
              if (previouslyOpenedClause && previouslyOpenedClause !== clauseGroup) {
                const prevCollapse = bootstrap.Collapse.getOrCreateInstance(previouslyOpenedClause);
                prevCollapse.hide();
              }
              bsCollapse.show();
              previouslyOpenedClause = clauseGroup;
            }
            
            questionCard.scrollIntoView({ behavior: "smooth", block: "center" });
            questionCard.style.transition = "background-color 0.5s ease";
            questionCard.style.backgroundColor = "#fff3cd";
            setTimeout(() => {
              questionCard.style.backgroundColor = "";
            }, 1500);
            }, 400);
            });
            
            document.getElementById("previewButton").addEventListener("click", function () {
            const previewContent = document.getElementById("previewContent");
            previewContent.innerHTML = "";
            
            const questions = <?= json_encode($questions) ?>;
            const subClauseScreenshots = <?= json_encode($subClauseScreenshots) ?>;
            const screenshotPaths = <?= json_encode($screenshotData) ?>;
            const certificationTypesJavasript = <?= json_encode($certificationTypesJavasript) ?>;
            const documentData = <?= json_encode($documentData) ?>;
            
            let hasMissingData = false;
            const groupedScreenshots = {};
            
            subClauseScreenshots.forEach(s => {
            const showIt = s.config_mode !== "AuditBased" || certificationTypesJavasript.includes(String(s.audit_type_id));
            if (!showIt) return;
            const subClauseId = s.sub_clause_id;
            const isFilled = screenshotPaths[s.screenshot_question_id]?.length > 0;
            const entry = { name: s.name, isFilled };
            if (!groupedScreenshots[subClauseId]) groupedScreenshots[subClauseId] = [];
            groupedScreenshots[subClauseId].push(entry);
            });
            
            Object.entries(questions).forEach(([clauseNumber, questionsList]) => {
            const clauseDiv = document.createElement("div");
            clauseDiv.classList.add("clause-group");
            
            const clauseHeader = document.createElement("div");
            clauseHeader.classList.add("clause-header");
            clauseHeader.innerText = `Clause ${clauseNumber}`;
            clauseDiv.appendChild(clauseHeader);
            
            questionsList.forEach(question => {
              const subClauseId = question.id;
              const screenshots = groupedScreenshots[subClauseId] || [];
            
              const hasDocument = documentData[question.id]?.every(
                (doc) => doc.name?.trim() && doc.version?.trim() && doc.date?.trim()
              ) ?? false;
            
              const hasScreenshot = screenshots.some(ss => ss.isFilled);
              if (!hasDocument || !hasScreenshot) hasMissingData = true;
            
              const statusBadge = hasDocument && hasScreenshot
                ? `<span class="status-badge status-complete">Complete</span>`
                : `<span class="status-badge status-incomplete">Incomplete</span>`;
            
              const questionCard = document.createElement("div");
              questionCard.classList.add("question-card");
              questionCard.innerHTML = `
                <div class="question-header" id="${question.sub_clause}">
                  ${question.sub_clause}: ${question.sub_clause_name}
                </div>
                <div><strong>Status:</strong> ${statusBadge}</div>
                <div class="details">
                  <span class="${hasDocument ? "complete" : "incomplete"}">
                    <strong>Documents:</strong> ${hasDocument ? "✅ All Fields Filled" : "❌ Missing Fields"}
                  </span>
                  <span class="${hasScreenshot ? "complete" : "incomplete"}">
                    <strong>Screenshots:</strong> ${hasScreenshot ? "✅ Screenshots Provided" : "❌ Missing Screenshots"}
                  </span>
                </div>
              `;
            
              const detailDiv = questionCard.querySelector(".details");
              if (screenshots.length > 0) {
                const wrapper = document.createElement("div");
                wrapper.style.marginTop = "10px";
                screenshots.forEach(item => {
                  const chip = document.createElement("span");
                  chip.className = `screenshot-chip ${item.isFilled ? "filled" : "missing"}`;
                  chip.innerHTML = `${item.isFilled ? "✅" : "❌"} ${item.name}`;
                  wrapper.appendChild(chip);
                });
                detailDiv.appendChild(wrapper);
              }
            
              clauseDiv.appendChild(questionCard);
            });
            
            previewContent.appendChild(clauseDiv);
            });
            
            if (hasMissingData) {
            const warning = document.createElement("div");
            warning.style.color = "red";
            warning.style.fontWeight = "bold";
            warning.style.marginBottom = "10px";
            warning.innerHTML = "⚠️ Some fields are incomplete. Please review before submitting.";
            previewContent.prepend(warning);
            }
            
            if (!document.getElementById("chipStyles")) {
            const style = document.createElement("style");
            style.id = "chipStyles";
            style.textContent = `
              .screenshot-chip {
                display: inline-block;
                padding: 4px 10px;
                margin: 4px 6px 0 0;
                border-radius: 20px;
                font-size: 13px;
                font-weight: 500;
              }
              .screenshot-chip.filled {
                background-color: #d1e7dd;
                color: #0f5132;
                border: 1px solid #badbcc;
              }
              .screenshot-chip.missing {
                background-color: #f8d7da;
                color: #842029;
                border: 1px solid #f5c2c7;
              }
              #previewContent .question-card {
                cursor: pointer;
                transition: box-shadow 0.2s ease, transform 0.2s ease;
              }
              #previewContent .question-card:hover {
                box-shadow: 0 0 0 3px #0d6efd3b;
                transform: scale(1.01);
              }
            `;
            document.head.appendChild(style);
            }
            
            new bootstrap.Modal(document.getElementById("previewModal")).show();
            });
            });
            
            //new code added
            // ✅ Click-to-jump logic from Preview Modal to Clause
            
            document.addEventListener("DOMContentLoaded", function () {
            // Track currently opened clause to close it when switching
            let previouslyOpenedClause = null;
            
            // Delegate click event for all dynamically added .question-card inside #previewContent
            document.getElementById("previewContent").addEventListener("click", function (e) {
            const targetCard = e.target.closest(".question-card");
            if (!targetCard) return;
            
            const header = targetCard.querySelector(".question-header");
            if (!header || !header.id) return;
            
            const subClauseId = header.id;
            
            // Hide preview modal
            const modalEl = document.getElementById("previewModal");
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            modalInstance.hide();
            
            // Wait for modal to fully close before navigating
            setTimeout(() => {
            const questionCard = document.querySelector(`.question-card[id='${subClauseId}']`);
            if (!questionCard) return console.warn("❌ No question card found for:", subClauseId);
            
            const clauseGroup = questionCard.closest(".collapse");
            if (clauseGroup && clauseGroup.classList.contains("collapse")) {
              const bsCollapse = bootstrap.Collapse.getOrCreateInstance(clauseGroup);
            
              // Collapse previously opened clause if different
              if (previouslyOpenedClause && previouslyOpenedClause !== clauseGroup) {
                const prevCollapse = bootstrap.Collapse.getOrCreateInstance(previouslyOpenedClause);
                prevCollapse.hide();
              }
            
              bsCollapse.show();
              previouslyOpenedClause = clauseGroup;
            }
            
            questionCard.scrollIntoView({ behavior: "smooth", block: "center" });
            
            // Flash/highlight effect
            questionCard.style.transition = "background-color 0.5s ease";
            questionCard.style.backgroundColor = "#fff3cd";
            setTimeout(() => {
              questionCard.style.backgroundColor = "";
            }, 1500);
            }, 400);
            });
            });
            
            
        </script>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
            
                    function renderSOATable(data) {
                        const container = document.getElementById("soaTableContainer");
            
                        // Group by Annex Section
                        const grouped = {};
                        data.forEach(item => {
                            if (!grouped[item.annex_section]) grouped[item.annex_section] = [];
                            grouped[item.annex_section].push(item);
                        });
            
                        let html = `
                            <style>
                                #soaTableContainer table {
                                    font-size: 13px;
                                }
                                #soaTableContainer thead th {
                                    position: sticky;
                                    top: 0;
                                    background: #fff;
                                    z-index: 10;
                                    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
                                    text-align: center;
                                }
                                #soaTableContainer tbody tr:hover {
                                    background-color: #f9f9f9;
                                }
                                #soaTableContainer textarea {
                                    min-width: 180px;
                                    max-width: 300px;
                                }
                                .soa-group-header {
                                    background-color: #f1f1f1;
                                    font-weight: bold;
                                    padding: 8px;
                                    font-size: 15px;
                                    border: 1px solid #dee2e6;
                                    margin-top: 12px;
                                }
                            </style>
                        `;
            
                        for (const annex in grouped) {
                            html += `<div class="soa-group-header">📂 Annex ${annex}</div>`;
                            html += `
                                <table class="table table-bordered table-sm" style="margin-bottom: 30px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 60px;">Code</th>
                                            <th style="min-width: 250px;">Control Name</th>
                                            <th>Applicable</th>
                                            <th>Verified</th>
                                            <th>Compliant</th>
                                            <th>OFI</th>
                                            <th>Comments</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                            `;
            
                            grouped[annex].forEach(item => {
                                html += `
                                    <tr data-id="${item.id}">
                                        <td class="text-center">${item.control_code}</td>
                                        <td>
                                            <span title="${item.control_description}" style="cursor: help;">
                                                ${item.control_name}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <select class="form-select form-select-sm soa-applicable" style="min-width: 80px;">
                                                <option value="YES" ${item.applicable === "YES" ? "selected" : ""}>YES</option>
                                                <option value="NO" ${item.applicable === "NO" ? "selected" : ""}>NO</option>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input soa-verified" ${item.verified ? "checked" : ""}>
                                        </td>
                                        <td class="text-center">
                                            <select class="form-select form-select-sm soa-compliant" style="min-width: 80px;">
                                                <option value="YES" ${item.compliant === "YES" ? "selected" : ""}>YES</option>
                                                <option value="NO" ${item.compliant === "NO" ? "selected" : ""}>NO</option>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input soa-ofi" ${item.ofi ? "checked" : ""}>
                                        </td>
                                        <td>
                                            <textarea class="form-control form-control-sm soa-comments" rows="2">${item.comments ?? ""}</textarea>
                                        </td>
                                    </tr>
                                `;
                            });
            
                            html += `</tbody></table>`;
                        }
            
                        container.innerHTML = html;
            
                        // Enable tooltips if using Bootstrap 5
                        const tooltipTriggerList = [].slice.call(container.querySelectorAll('[title]'));
                        tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
            }
            
            
                // Load SOA when modal opens
                document.getElementById("soaButton").addEventListener("click", function () {
                    document.getElementById("soaTableContainer").innerHTML = `<p>Loading...</p>`;
                    fetch(`fetch_soa.php?id=${certificationID}`)
                        .then(res => res.json())
                        .then(json => {
                            if (json.success) {
                                renderSOATable(json.data);
                            } else {
                                document.getElementById("soaTableContainer").innerHTML = `<div class="alert alert-danger">${json.message}</div>`;
                            }
                        })
                        .catch(() => {
                            document.getElementById("soaTableContainer").innerHTML = `<div class="alert alert-danger">Failed to load SOA data.</div>`;
                        });
                });
            
                // Save SOA data
                document.getElementById("saveSOAData").addEventListener("click", function () {
                    const rows = document.querySelectorAll("#soaTableContainer tbody tr");
                    const soaData = [];
            
                    rows.forEach(row => {
                        soaData.push({
                            id: row.getAttribute("data-id"),
                            applicable: row.querySelector(".soa-applicable").value,
                            verified: row.querySelector(".soa-verified").checked,
                            compliant: row.querySelector(".soa-compliant").value,
                            ofi: row.querySelector(".soa-ofi").checked,
                            comments: row.querySelector(".soa-comments").value.trim()
                        });
                    });
            
                    fetch("save_soa.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({
                            certification_id: certificationID,
                            soa_data: soaData
                        }),
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            alert("✅ SOA data saved successfully.");
                        } else {
                            alert("❌ Failed to save SOA data.");
                        }
                    })
                    .catch(() => {
                        alert("❌ Network error while saving SOA.");
                    });
                });
            });
        </script>
        <script >
            document.getElementById('questionsForm').addEventListener('submit', function(e) {
              e.preventDefault();
            
              // Build FormData for save_questions.php
              const formData = new FormData(this);
              // ... existing code that calls save_questions.php ...
              fetch('save_questions.php', {
                method: 'POST',
                body: formData
              })
              .then(r => r.json())
              .then(data => {
                if (!data.success) {
                  toastr.error(data.message);
                  throw new Error(data.message);
                }
                toastr.success(data.message);
            
                // —— NOW: call save_nc_data.php —— 
                const ncForm = new FormData();
                ncForm.append('certification_id', certificationID);
            
                // collect each status select
                document.querySelectorAll('select[name^="status"]').forEach(select => {
                  ncForm.append(select.name, select.value);
                });
            
                return fetch('save_nc_data.php', {
                  method: 'POST',
                  body: ncForm
                });
              })
              .then(r => r.json())
              .then(ncResp => {
                if (ncResp.success) {
                  toastr.success(ncResp.message);
                } else {
                  toastr.error('NC error: ' + ncResp.message);
                }
              })
              .catch(err => {
                console.error(err);
                // any errors already shown via toastr
              });
            });
                
        </script>
    </body>
</html>