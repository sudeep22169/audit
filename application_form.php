<?php
// Include database connection
include '../includes/db.php';

// Get CertificationID from the query string or set it statically for testing
$certificationID = 39; // Replace with a valid CertificationID from your database

if (!$certificationID) {
    echo '<div class="alert alert-danger">Invalid Certification ID.</div>';
    exit;
}

$query = "
    SELECT 
        c.CertificationID, 
        c.CustomerID, 
        c.Standard, 
        c.AuditType, 
        c.Scope, 
        c.ProcessDetails, 
        c.DesignIncluded, 
        c.TotalEmployees AS CertTotalEmployees,
        c.EmployeesUnderScope AS CertEmployeesUnderScope, 
        c.AdditionalShifts, 
        c.ShiftsCount, 
        c.IsTransfer, 
        c.PreviousCBEmail, 
        c.AuditLanguage, 
        c.InterpreterNeeded, 
        c.AuditDateStart, 
        c.AuditDateEnd, 
        c.ScopeExclusion, 
        c.CertificationType, 

        cu.CompanyName, 
        cu.ContactPersonName, 
        cu.ContactPersonJobTitle, 
        cu.ContactPersonEmail, 
        cu.ContactPersonPhone, 
        cu.FoundationDate, 
        cu.WebsiteLink, 
        cu.Address AS CustomerAddress, 
        cu.TotalEmployees AS CustomerTotalEmployees, 
        cu.EmployeesUnderScope AS CustomerEmployeesUnderScope, 
        cu.BackupContactName, 
        cu.BackupContactJobTitle, 
        cu.BackupContactEmail, 
        cu.BackupContactNumber, 
        cu.AccountsPayableName, 
        cu.AccountsPayableJobTitle, 
        cu.AccountsPayableEmail, 
        cu.AccountsPayableContactNumber, 
        cu.LastUpdate
    FROM certifications c
    JOIN customers cu ON c.CustomerID = cu.CustomerID
    WHERE c.CertificationID = ?
";


// Debugging step: display the query (to ensure it is structured as expected)
echo "<strong>Executing Query:</strong> $query<br>";

// Prepare the statement
$stmt = $conn->prepare($query);

if (!$stmt) {
    // Log the SQL error and display a debug message
    error_log("SQL Prepare Error: " . $conn->error);
    echo '<div class="alert alert-danger">Database query preparation failed. Error: ' . htmlspecialchars($conn->error) . '</div>';
    exit;
}

// Bind the parameter
$stmt->bind_param("i", $certificationID);

// Execute the statement
if (!$stmt->execute()) {
    // Log and display the execution error
    error_log("SQL Execution Error: " . $stmt->error);
    echo '<div class="alert alert-danger">Database query execution failed. Error: ' . htmlspecialchars($stmt->error) . '</div>';
    exit;
}

// Get the result
$result = $stmt->get_result();

if (!$result) {
    // Log and display the result fetching error
    error_log("SQL Result Error: " . $conn->error);
    echo '<div class="alert alert-danger">Database query result retrieval failed. Error: ' . htmlspecialchars($conn->error) . '</div>';
    exit;
}

// Fetch the data
$certification = $result->fetch_assoc();

if (!$certification) {
    echo '<div class="alert alert-danger">No certification found with the given ID.</div>';
    exit;
}

// Display fetched data for debugging
echo "<strong>Fetched Data:</strong><pre>";
print_r($certification);
echo "</pre>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration of New Client</title>
    <link rel="stylesheet" href="applicationform.css">
    <style>
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .header .logo {
            width: 150px;
        }
        .header .contact-info {
            text-align: right;
            font-size: 14px;
            line-height: 1.5;
        }
        .form-section table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .form-section th, .form-section td {
            border: 1px solid #ddd;
            padding: 8px;
        }
        .form-section th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="client-form">
    <!-- Header Section with Logo -->
    <div class="header">
        <div class="logo-container">
            <img src="logo.jpeg" alt="Company Logo" class="logo">
        </div>
        <div class="contact-info">
            www.gcerti.com<br>
            T: 82-2-3157-1557 F: 02)6944-8199<br>
            gcerti@gcerti.com
        </div>
    </div>
    <h2>REGISTRATION OF NEW CLIENT</h2>
    <!-- Standard and Audit Type -->
    <div class="form-section">
        <table>
            <thead>
                <tr>
                    <th>Standard</th>
                    <th>Audit Type</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= htmlspecialchars($certification['Standard']) ?></td>
                    <td><?= htmlspecialchars($certification['AuditType']) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Company Information -->
    <div class="form-section">
        <label>Company Information</label>
        <table>
            <tr>
                <th>Company Name</th>
                <td><input type="text" value="<?= htmlspecialchars($certification['CompanyName']) ?>" readonly></td>
            </tr>
            <tr>
                <th>Address</th>
                <td><textarea rows="2" readonly><?= htmlspecialchars($certification['CustomerAddress']) ?></textarea></td>
            </tr>
            <tr>
                <th>Scope</th>
                <td><textarea rows="2" readonly><?= htmlspecialchars($certification['Scope']) ?></textarea></td>
            </tr>
            <tr>
                <th>Exclusion with Justifications</th>
                <td><textarea rows="2" readonly><?= htmlspecialchars($certification['ScopeExclusion']) ?></textarea></td>
            </tr>
            <tr>
                <th>Describe the Process in Detail</th>
                <td><textarea rows="2" readonly><?= htmlspecialchars($certification['ProcessDetails']) ?></textarea></td>
            </tr>
        </table>
    </div>

    <!-- Customer Details -->
    <div class="form-section">
        <label>Customer Details</label>
        <table>
            <tr>
                <th>Application Date</th>
                <td><input type="text" value="y" readonly></td>
                <th>Telephone</th>
                <td><input type="text" value="y" readonly></td>
            </tr>
            <tr>
                <th>Website</th>
                <td><input type="text" value="<?= htmlspecialchars($certification['WebsiteLink']) ?>" readonly></td>
                <th>Email</th>
                <td><input type="text" value="<?= htmlspecialchars($certification['ContactPersonEmail']) ?>" readonly></td>
            </tr>
            <tr>
                <th>Contact Person</th>
                <td><input type="text" value="<?= htmlspecialchars($certification['ContactPersonName']) ?>" readonly></td>
                <th>Cell Phone</th>
                <td><input type="text" value="<?= htmlspecialchars($certification['ContactPersonPhone']) ?>" readonly></td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
