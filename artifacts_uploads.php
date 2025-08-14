<?php
session_start();
require_once '../includes/db.php';
$allowedRoles = [1, 2, 3, 4]; // Allowed roles for this page
checkAccess($allowedRoles);
include '../authcheck.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Multi-Section File Upload</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
  <div class="container mx-auto mt-10 p-5">
    <?php include "menu.php"; ?>
    <div class="bg-white shadow-md rounded-lg p-8">
      <h2 class="text-2xl font-semibold text-gray-700 mb-4">Upload Required Documents</h2>

      <!-- Dynamic Upload Sections -->
      <div id="upload-sections"></div>

    </div>
  </div>

  <script type="text/javascript">
    document.addEventListener("DOMContentLoaded", function () {
        // ✅ Define upload sections ONCE
        const uploadSections = [
            { id: "business_license", name: "Business License" },
            { id: "internal_audit", name: "Internal Audit Report" },
            { id: "management_review", name: "Management Review Meeting Report" },
            { id: "supporting_docs", name: "Any Other Supporting Documents" },
            { id: "soa", name: "Statement of Applicability (SOA) - Only for ISO 27001" }
        ];

        const uploadContainer = document.getElementById("upload-sections");

        // ✅ Get certification_id from URL
        const urlParams = new URLSearchParams(window.location.search);
        const certificationID = urlParams.get("id") || 123; // Default to 123 if missing

        // ✅ Generate HTML dynamically
        uploadSections.forEach(section => {
            uploadContainer.innerHTML += `
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold text-gray-800">${section.name}</h3>
                            <div 
                                class="border-2 border-dashed border-blue-500 rounded-lg p-6 flex flex-col justify-center items-center text-gray-500 cursor-pointer hover:bg-blue-50 transition upload-box"
                                data-section="${section.id}"
                            >
                                <svg class="w-10 h-10 text-blue-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 104-4h7a4 4 0 100-8m-1 16h-6"></path>
                                </svg>
                                <p class="mt-2 text-sm">Drag & drop files here or <span class="text-blue-600 underline">click to upload</span>.</p>
                                <input type="file" id="file-input-${section.id}" multiple class="hidden" />
                            </div>

                            <!-- Table for Uploaded Files -->
                            <div class="mt-4">
                                <h4 class="text-sm text-gray-700 font-semibold">Uploaded Files:</h4>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full border-collapse border border-gray-300 text-sm">
                                        <thead>
                                            <tr class="bg-gray-200">
                                                <th class="px-4 py-2 border">File Name</th>
                                                <th class="px-4 py-2 border">Upload Date</th>
                                                <th class="px-4 py-2 border">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="file-table-body-${section.id}">
                                            <tr class="empty-row">
                                                <td colspan="3" class="text-center py-4 text-gray-500">No files uploaded yet.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
`;

        });

        // ✅ Attach event listeners for uploads
        document.querySelectorAll(".upload-box").forEach(box => {
            box.addEventListener("click", function () {
                const section = this.getAttribute("data-section");
                document.getElementById(`file-input-${section}`).click();
            });
        });

        uploadSections.forEach(section => {
            document.getElementById(`file-input-${section.id}`).addEventListener("change", function (event) {
                handleFileUpload(event, section.id);
            });
        });

        // ✅ Fetch existing files from database
        fetchExistingFiles(certificationID);
    });

    function fetchExistingFiles(certificationID) {
    fetch(`fetch_files.php?certification_id=${certificationID}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                data.files.forEach(file => {
                    const fileTableBody = document.getElementById(`file-table-body-${file.file_category}`);
                    if (fileTableBody) {
                        // Remove placeholder row if exists
                        const placeholderRow = fileTableBody.querySelector(".empty-row");
                        if (placeholderRow) placeholderRow.remove();

                        // Prevent duplicate file entries
                        if (!fileTableBody.querySelector(`[data-file="${file.file_path}"]`)) {
                            const row = document.createElement("tr");
                            row.setAttribute("data-file", file.file_path);
                            row.innerHTML = `
                                <td class="px-4 py-2 border">
                                    <a href="${file.file_path}" target="_blank" class="text-blue-600 hover:underline">${file.file_name}</a>
                                </td>
                                <td class="px-4 py-2 border text-center">${file.uploaded_at}</td>
                                <td class="px-4 py-2 border text-center">
                                    <button class="text-red-600 hover:underline text-xs ml-3" onclick="deleteFile('${file.file_path}', this, '${file.file_category}')">Delete</button>
                                </td>
                            `;
                            fileTableBody.appendChild(row);
                        }
                    }
                });
            } else {
                console.error("Error fetching files:", data.message);
            }
        })
        .catch(error => console.error("Fetch error:", error));
    }


    function handleFileUpload(event, section) {
    const files = event.target.files;
    if (!files.length) return;

    const certificationID = new URLSearchParams(window.location.search).get("id") || 123;

    // 🔍 Ensure required elements exist before modifying
    const progressBarContainer = document.getElementById(`progress-bar-container-${section}`);
    const progressBar = document.getElementById(`progress-bar-${section}`);
    const uploadMessage = document.getElementById(`upload-message-${section}`);

    if (!progressBarContainer || !progressBar || !uploadMessage) {
        console.warn(`Missing progress bar elements for section '${section}'.`);
    } else {
        // Show progress bar
        progressBarContainer.classList.remove("hidden");
        progressBar.style.width = "0%";
    }

    let formData = new FormData();
    formData.append("certification_id", certificationID);
    formData.append("file_category", section);

    for (const file of files) {
        formData.append("files[]", file);
    }

    let xhr = new XMLHttpRequest();
    xhr.open("POST", "save_files.php", true);

    xhr.upload.onprogress = function (event) {
        if (event.lengthComputable && progressBar) {
            let percentComplete = (event.loaded / event.total) * 100;
            progressBar.style.width = `${percentComplete}%`;
        }
    };

    xhr.onload = function () {
        if (xhr.status === 200) {
            let response = JSON.parse(xhr.responseText);
            if (response.success) {
                if (uploadMessage) uploadMessage.textContent = "Upload Complete!";
                if (progressBarContainer) progressBarContainer.classList.add("hidden");

                // Refresh file list after upload
                fetchExistingFiles(certificationID);
            } else {
                if (uploadMessage) uploadMessage.textContent = "Upload Failed!";
            }
        }
    };

    xhr.onerror = function () {
        if (uploadMessage) uploadMessage.textContent = "Error uploading files!";
    };

    xhr.send(formData);
}


    function deleteFile(filePath, button, section) {
    // Show confirmation dialog before deleting
    if (!confirm("Are you sure you want to delete this file?")) {
        return; // Exit if user cancels
    }

    let formData = new FormData();
    formData.append("file_path", filePath);

    fetch("delete_file.php", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the file row from the table
            button.parentElement.parentElement.remove();

            // Show success message
            alert("File deleted successfully!");

            // Check if no files remain and show "No files uploaded yet" message
            const fileTableBody = document.getElementById(`file-table-body-${section}`);
            if (fileTableBody.children.length === 0) {
                fileTableBody.innerHTML = `<tr class="empty-row"><td colspan="3" class="text-center py-4 text-gray-500">No files uploaded yet.</td></tr>`;
            }
        } else {
            alert("Error deleting file: " + data.message);
        }
    })
    .catch(error => {
        console.error("Error deleting file:", error);
        alert("An error occurred while deleting the file.");
    });
}

  </script>

</body>
</html>
