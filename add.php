<?php
    include '../authcheck.php';
    include '../includes/db.php';
    
    $allowedRoles = [1,4]; // Allowed roles for this page (Admin & Auditor)
    checkAccess($allowedRoles);
    ?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <link rel="stylesheet" href="styles.css">
        <?php require_once("../includes/header.php") ?>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>  
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    </head>
    <body>
        <div class="d-flex vh-100">
            <!-- Sidebar -->
            <div class="sidebar bg-dark text-white p-0 flex-shrink-0" style="width: 250px;">
                <?php require_once '../includes/sidebar.php'; ?>
            </div>
            <!-- Main Content -->
            <main class="container mt-5 flex-grow-1 p-4 d-flex flex-column overflow-auto">
                <form id="addCertificationForm">
                    <!-- Certification Information Section -->
                    <div class="form-section open">
                        <h3>Certification Information <i class="fas fa-chevron-down"></i></h3>
                        <div class="form-section-content">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="customer_id" class="form-label">Customer</label>
                                    <select name="customer_id" id="customer_id" class="form-control" >
                                        <option value="">Select Customer</option>
                                        <?php
                                            // Fetch customers from the database
                                            $query = "SELECT CustomerID AS id, CompanyName AS name FROM customers ORDER BY CompanyName ASC";
                                            $result = $conn->query($query);
                                            
                                            if ($result && $result->num_rows > 0) {
                                                while ($row = $result->fetch_assoc()) {
                                                    echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</option>';
                                                }
                                            } else {
                                                echo '<option value="">No Customers Found</option>';
                                            }
                                            
                                            //   $conn->close(); // Close the database connection
                                            ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="cert_type" class="form-label">Certification Type</label>
                                    <select name="cert_type[]" id="cert_type" class="form-control" multiple >
                                    <?php
                                        // Fetch certification types from audits_v2
                                        $auditsQuery = "SELECT id, name FROM audits_v2 ORDER BY name ASC";
                                        $auditsResult = $conn->query($auditsQuery);
                                        
                                        if ($auditsResult && $auditsResult->num_rows > 0) {
                                            while ($audit = $auditsResult->fetch_assoc()) {
                                                echo '<option value="' . $audit['id'] . '">' . htmlspecialchars($audit['name']) . '</option>';
                                            }
                                        } else {
                                            echo '<option value="">No Certifications Found</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div id="dynamicFieldsContainer"></div>
                                <!-- Dynamic fields appear here -->
                                <!-- Exclusions with Justifications -->
                                <div class="mb-3">
                                    <label for="exclusions" class="form-label">Exclusions with Justifications</label>
                                    <textarea name="exclusions" id="exclusions" class="form-control" rows="3"></textarea>
                                </div>
                                <!-- Is Design & Development Included -->
                                <div id="designSection" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Is Design & Development included?</label>
                                        <div>
                                            <label class="me-3"><input type="radio" name="design_included" value="1"> Yes</label>
                                            <label><input type="radio" name="design_included" value="0" checked> No</label>
                                        </div>
                                    </div>
                                </div>
                                <!-- Process in Detail -->
                                <div class="mb-3">
                                    <label for="process_details" class="form-label">Please describe the process in detail</label>
                                    <textarea name="process_details" id="process_details" class="form-control" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Employee Information Section -->
                    <div class="form-section">
                        <h3>Employee Information <i class="fas fa-chevron-down"></i></h3>
                        <div class="form-section-content">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="total_emp" class="form-label">Total Employees</label>
                                    <input type="number" name="total_emp" id="total_emp" class="form-control" >
                                </div>
                                <div class="col-md-6">
                                    <label for="scope_emp" class="form-label">Total Employees under scope</label>
                                    <input type="number" name="scope_emp" id="scope_emp" class="form-control" >
                                </div>
                            </div>
                            <h4 class="mb-3">Please enter the Employees details below:</h4>
                            <table id="employeeTable" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Organization Unit</th>
                                        <th>No. of Employees</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <select name="orgunit[]" class="form-control" >
                                                <option value="">Select Unit</option>
                                                <option value="Executive Management">Executive Management</option>
                                                <option value="Quality Control">Quality Control</option>
                                                <option value="IT">IT</option>
                                                <option value="HR">HR</option>
                                                <option value="Information Security">Information Security</option>
                                                <option value="Facility Security">Facility Security</option>
                                                <option value="Contracts">Contracts</option>
                                                <option value="Program Management">Program Management</option>
                                                <option value="Sales & Marketing">Sales & Marketing</option>
                                                <option value="Others">Others</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" name="employees[]" class="form-control employee-count" >
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-danger removeRow"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" id="addRow" class="add-row-btn"><i class="fas fa-plus"></i> Add Row</button>
                            <p id="errorMessage" class="error-message d-none">The total number of employees does not match the employees under scope.</p>
                        </div>
                    </div>
                    <!-- Additional Details Section -->
                    <div class="form-section">
                        <h3>Additional Details <i class="fas fa-chevron-down"></i></h3>
                        <div class="form-section-content">
                            <div class="mb-3">
                                <label>Are there any additional shifts?</label>
                                <div>
                                    <label class="me-3"><input type="radio" name="add_shifts" value="1"> Yes</label>
                                    <label><input type="radio" name="add_shifts" value="0" checked> No</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="shifts_count" class="form-label">If yes, how many shifts are there?</label>
                                <input type="number" name="shifts_count" id="shifts_count" class="form-control" value="0">
                            </div>
                            <div class="mb-3">
                                <label>Is it a transfer certificate?</label>
                                <div>
                                    <label class="me-3"><input type="radio" name="transfer" value="1"> Yes</label>
                                    <label><input type="radio" name="transfer" value="0" checked> No</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="email_preCB" class="form-label">Email address of previous certification body</label>
                                <input type="email" name="email_preCB" id="email_preCB" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label for="audit_lang" class="form-label">Audit Language</label>
                                <input type="text" name="audit_lang" id="audit_lang" class="form-control" value="English">
                            </div>
                            <div class="mb-3">
                                <label>Do you need an interpreter during audit?</label>
                                <div>
                                    <label class="me-3"><input type="radio" name="interpreter" value="1"> Yes</label>
                                    <label><input type="radio" name="interpreter" value="0" checked> No</label>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="req_audit_date" class="form-label">Requested Audit Date (Start)</label>
                                    <input type="date" name="req_audit_date" id="req_audit_date" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label for="req_audit_date2" class="form-label">Requested Audit Date (End)</label>
                                    <input type="date" name="req_audit_date2" id="req_audit_date2" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Questionnaire Section -->
                    <div class="form-section">
                        <h3>Questionnaire <i class="fas fa-chevron-down"></i></h3>
                        <div class="form-section-content">
                            <div class="mb-3">
                                <label for="consultancy" class="form-label">Whether consultancy relating to the management system to be certified has been provided and, if so, by whom.</label>
                                <textarea name="consultancy" id="consultancy" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="certification_activity" class="form-label">Any other points influencing the certification activity? (language, safety conditions, threats to impartiality, etc.)</label>
                                <textarea name="certification_activity" id="certification_activity" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="outsourced_processes" class="form-label">Please describe the Outsourced processes</label>
                                <textarea name="outsourced_processes" id="outsourced_processes" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="technical_resources" class="form-label">Please describe the Technical resources (i.e., number of machines, number of product lines)</label>
                                <textarea name="technical_resources" id="technical_resources" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="design_responsibility" class="form-label">Design responsibility. If no Design, please attach the evidence (only QMS): A copy of the page where the manual says Exclusions of 8.3 Design</label>
                                <textarea name="design_responsibility" id="design_responsibility" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="seasonal_issues" class="form-label">Are there seasonal issues? (Seasonal products, activities)</label>
                                <textarea name="seasonal_issues" id="seasonal_issues" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="legal_regulations" class="form-label">Please describe the Relevant legal regulations</label>
                                <textarea name="legal_regulations" id="legal_regulations" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="functions" class="form-label">Please describe the Functions (i.e., sales and marketing)</label>
                                <textarea name="functions" id="functions" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <!-- Additional Information Section -->
                    <!-- Additional Information Section -->
                    <div class="form-section border rounded p-3 mb-4">
                        <div class="d-flex align-items-start gap-4">
                            <!-- Report Number block -->
                            <div class="d-flex flex-column" style="min-width:180px;">
                                <label for="reportNumber" class="form-label mb-1">Report Number</label>
                                <input
                                    type="text"
                                    id="reportNumber"
                                    name="reportNumber"
                                    class="form-control"
                                    value="1"
                                    />
                            </div>
                            <!-- Site Audit Type block -->
                            <div class="d-flex flex-column">
                                <label class="form-label mb-1">Site Audit Type</label>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check mb-0">
                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="siteAuditType"
                                            id="singleSite"
                                            value="single"
                                            checked
                                            />
                                        <label class="form-check-label mb-0" for="singleSite">
                                        Single Site Audit
                                        </label>
                                    </div>
                                    <div class="form-check mb-0">
                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="siteAuditType"
                                            id="multiSite"
                                            value="multi"
                                            />
                                        <label class="form-check-label mb-0" for="multiSite">
                                        Multi-Site Audit
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Address Section -->
                    <!-- Address Section -->
                    <div id="addressSection" class="mb-3">
                        <label class="form-label">Site Addresses</label>
                        <table id="addressesTable" class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Address</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <button type="button" id="addAddress" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus"></i> Add Address
                        </button>
                    </div>
                    <!--Customer's Personnel Participating -->
                    <div id="personnelSection" class="mb-3">
                        <label class="form-label">Customer's Personnel Participating</label>
                        <table id="personnelTable" class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Title</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <button type="button" id="addPerson" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus"></i> Add Person
                        </button>
                    </div>
                    <!-- Antscorp Personnel Participating -->
                    <div id="antscorpsection" class="mb-4">
                        <label class="form-label">ANTS CORP Personnel Participating</label>
                        <table id="antscorptable" class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Title</th>
                                    <th>Email</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- rows get injected here -->
                            </tbody>
                        </table>
                        <button type="button" id="addConsultant" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus"></i> Add Consultant
                        </button>
                    </div>
                    <!-- Submit Button -->
                    <div class="text-center">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Submit</button>
                    </div>
                </form>
            </main>
        </div>
        <script>
            $(document).ready(function() {
              // ─────────────────────────────────────────────────────────────
              // A) Certification‐type JSON + Select2 + Design toggle
              // ─────────────────────────────────────────────────────────────
              var dynamicFieldsContainer = $('#dynamicFieldsContainer'),
                  jsonDataField          = $('#jsonData');
            
              if (jsonDataField.length === 0) {
                jsonDataField = $('<input>')
                  .attr({ type: 'hidden', id: 'jsonData', name: 'certificationData', value: '{}' })
                  .appendTo('#addCertificationForm');
              }
            
              function getValidJsonData() {
                var v = jsonDataField.val();
                if (!v || v === 'undefined') {
                  v = '{}';
                  jsonDataField.val(v);
                }
                try { return JSON.parse(v); }
                catch (e) {
                  jsonDataField.val('{}');
                  return {};
                }
              }
            
              $('#cert_type').on('change', function() {
                var selected = $(this).find('option:selected').map(function(i,opt){return opt.text;}).get(),
                    data     = getValidJsonData();
            
                $('.cert-block').each(function(){
                  var cert = $(this).data('cert');
                  if (selected.indexOf(cert) === -1) {
                    delete data[cert];
                    $(this).remove();
                  }
                });
            
                selected.forEach(function(cert){
                  if ($('.cert-block[data-cert="' + cert + '"]').length === 0) {
                    var html = ''
                      + '<div class="row"><div class="col-md-12">'
                      + '<div class="cert-block p-3 border rounded" data-cert="' + cert + '">'
                      + '<h5 class="mb-3 text-primary">'+cert+'</h5>'
                      + '<div class="row">'
                      + '<div class="col-md-6">'
                      + '<label class="form-label">Audit Type:</label>'
                      + '<select class="form-control audit-type" data-cert="'+cert+'">'
                      + '<option value="">Select Audit Type</option>'
                      + '<option>Initial</option><option>Surveillance</option><option>Recertification</option>'
                      + '</select></div>'
                      + '<div class="col-md-6">'
                      + '<label class="form-label">Scope:</label>'
                      +'<textarea class="form-control scope" data-cert="'+cert+'" rows="3"></textarea>'
                      + '</div></div></div></div></div>';
                    dynamicFieldsContainer.append(html);
                    data[cert] = { audit_type:'', scope:'' };
                  }
                });
            
                jsonDataField.val(JSON.stringify(data));
              });
            
              $(document).on('change', '.audit-type, .scope', function() {
                var cert = $(this).closest('.cert-block').data('cert'),
                    data = getValidJsonData();
                data[cert] = {
                  audit_type: $('.audit-type[data-cert="'+cert+'"]').val(),
                  scope:      $('.scope[data-cert="'+cert+'"]').val()
                };
                jsonDataField.val(JSON.stringify(data));
              });
            
              $('#cert_type').select2({ placeholder:'Select Certifications', allowClear:true });
            
              function toggleDesign() {
                var sel = $('#cert_type').find('option:selected').map(function(i,opt){return opt.text;}).get();
                $('#designSection').toggle(sel.indexOf('ISO 9001:2015 QMS') !== -1);
              }
              $('#cert_type').on('change', toggleDesign);
              toggleDesign();
            
            
              // ─────────────────────────────────────────────────────────────
              // B) Fetch customer address via AJAX + Address‐table logic
              // ─────────────────────────────────────────────────────────────
              var currentCustAddress = '';
            
              $('#customer_id').on('change', function(){
                var customerId = $(this).val();
                if (!customerId) {
                  currentCustAddress = '';
                  updateAddressSection();
                  return;
                }
                $.ajax({
                  url:      'fetch_customer_address.php',
                  method:   'POST',
                  dataType: 'json',
                  data:     { customer_id: customerId },
                  success: function(resp){
                    currentCustAddress = resp.address || '';
                    updateAddressSection();
                  },
                  error: function(){
                    toastr.error('Failed to load customer address.');
                    currentCustAddress = '';
                    updateAddressSection();
                  }
                });
              });
            
              $('input[name="site_audit_type"]').on('change', updateAddressSection);
            
              $('#addAddress').on('click', function(){
                var tbody = $('#addressesTable tbody'),
                    idx   = tbody.find('tr').length + 1;
                tbody.append(
                  '<tr>'
                  + '<td>' + idx + '</td>'
                  + '<td><input type="text" name="site_addresses[]" class="form-control"></td>'
                  + '<td><button type="button" class="btn btn-sm btn-danger removeAddress">'
                  + '<i class="fas fa-trash"></i></button></td>'
                  + '</tr>'
                );
              });
            
              $(document).on('click', '.removeAddress', function(){
                $(this).closest('tr').remove();
                $('#addressesTable tbody tr').each(function(i){
                  $(this).find('td:first').text(i+1);
                });
              });
            
              function updateAddressSection(){
                var type  = $('input[name="site_audit_type"]:checked').val(),
                    tbody = $('#addressesTable tbody');
                tbody.empty();
                if (type === 'single') {
                  $('#addAddress').hide();
                  tbody.append(
                    '<tr>'
                    + '<td>1</td>'
                    + '<td><input type="text" name="site_addresses[]" class="form-control" '
                    + 'value="'+currentCustAddress+'" readonly></td>'
                    + '<td></td>'
                    + '</tr>'
                  );
                } else {
                  $('#addAddress').show();
                  tbody.append(
                    '<tr>'
                    + '<td>1</td>'
                    + '<td><input type="text" name="site_addresses[]" class="form-control" '
                    + 'value="'+currentCustAddress+'"></td>'
                    + '<td><button type="button" class="btn btn-sm btn-danger removeAddress">'
                    + '<i class="fas fa-trash"></i></button></td>'
                    + '</tr>'
                  );
                }
              }
              updateAddressSection();
            
            
              // ─────────────────────────────────────────────────────────────
              // C) AJAX form submission
              // ─────────────────────────────────────────────────────────────
              $('#addCertificationForm').on('submit', function(e){
                e.preventDefault();
                var form    = this,
                    payload = $(form).serializeArray();
                payload.push({ name:'certificationData', value:jsonDataField.val() });
                $.ajax({
                  url:    'add_certification.php',
                  method: 'POST',
                  data:   payload,
                  success: function(resp){
                    var r = JSON.parse(resp);
                    if (r.success) {
                      toastr.success(r.message);
                      form.reset();
                      jsonDataField.val('{}');
                      dynamicFieldsContainer.empty();
                      $('#designSection').hide();
                    } else {
                      toastr.error(r.message);
                    }
                  },
                  error: function(){
                    toastr.error('An unexpected error occurred.');
                  }
                });
              });
            
            
              // ─────────────────────────────────────────────────────────────
              // D) Section collapse toggles
              // ─────────────────────────────────────────────────────────────
              $('.form-section h3').on('click', function(){
                $(this).closest('.form-section').toggleClass('open');
              });
            
            
              // ─────────────────────────────────────────────────────────────
              // E) Employee table & validation
              // ─────────────────────────────────────────────────────────────
              var employeeBody = $('#employeeTable tbody'),
                  addRowBtn    = $('#addRow'),
                  errMsg       = $('#errorMessage');
            
              addRowBtn.on('click', function(){
                employeeBody.append(
                  '<tr>'
                  + '<td><select name="orgunit[]" class="form-control" required>'
                  + '<option value="">Select Unit</option>'
                  + '<option>Executive Management</option>'
                  + '<option>Quality Control</option>'
                  + '<option>IT</option>'
                  + '<option>HR</option>'
                  + '<option>Information Security</option>'
                  + '<option>Facility Security</option>'
                  + '<option>Contracts</option>'
                  + '<option>Program Management</option>'
                  + '<option>Sales & Marketing</option>'
                  + '<option>Others</option>'
                  + '</select></td>'
                  + '<td><input type="number" name="employees[]" class="form-control employee-count" required></td>'
                  + '<td><button type="button" class="btn btn-danger removeRow">'
                  + '<i class="fas fa-trash"></i></button></td>'
                  + '</tr>'
                );
              });
            
              employeeBody.on('click', '.removeRow', function(){
                $(this).closest('tr').remove();
                validateEmployeeCount();
              });
            
              $(document).on('input', '.employee-count, #scope_emp', validateEmployeeCount);
            
              function validateEmployeeCount(){
                var total = 0;
                $('.employee-count').each(function(){
                  total += parseInt(this.value)||0;
                });
                var scope = parseInt($('#scope_emp').val())||0;
                if (total!==scope) errMsg.removeClass('d-none');
                else               errMsg.addClass('d-none');
              }
            });
        </script>
        <script>
            $(function(){
              // ─────────────────────────────────────────────────────────────
              // 1) Customer’s Personnel Participating (with AJAX fetch + repeater)
              // ─────────────────────────────────────────────────────────────
              var currentPersonnel = [];
            
              // Render customer personnel rows
              function updatePersonnelSection() {
                var $tbody = $('#personnelTable tbody');
                $tbody.empty();
            
                if (currentPersonnel.length) {
                  currentPersonnel.forEach(function(p){
                    $tbody.append(
                      '<tr>' +
                        '<td><input type="text" name="person_name[]"  class="form-control" value="' + (p.name  || '') + '"></td>' +
                        '<td><input type="text" name="person_title[]" class="form-control" value="' + (p.title || '') + '"></td>' +
                        '<td><input type="email" name="person_email[]" class="form-control" value="' + (p.email || '') + '"></td>' +
                        '<td><input type="text" name="person_phone[]" class="form-control" value="' + (p.phone || '') + '"></td>' +
                        '<td><button type="button" class="btn btn-sm btn-danger removePerson">' +
                             '<i class="fas fa-trash"></i>' +
                             '</button></td>' +
                      '</tr>'
                    );
                  });
                }
              }
            
              // Empty row helper (if you ever need it)
              function addEmptyPersonRow() {
                $('#personnelTable tbody').append(
                  '<tr>' +
                    '<td><input type="text" name="person_name[]"  class="form-control"></td>' +
                    '<td><input type="text" name="person_title[]" class="form-control"></td>' +
                    '<td><input type="email" name="person_email[]" class="form-control"></td>' +
                    '<td><input type="text" name="person_phone[]" class="form-control"></td>' +
                    '<td><button type="button" class="btn btn-sm btn-danger removePerson">' +
                         '<i class="fas fa-trash"></i>' +
                         '</button></td>' +
                  '</tr>'
                );
              }
            
              // Fetch on customer change
              $('#customer_id').on('change', function(){
                var cid = $(this).val();
                if (!cid) {
                  currentPersonnel = [];
                  updatePersonnelSection();
                  return;
                }
                $.ajax({
                  url:      'fetch_customer_personnel.php',
                  method:   'POST',
                  dataType: 'json',
                  data:     { customer_id: cid },
                  success: function(resp){
                    // expects { personnel: [ {name,title,email,phone}, ... ] }
                    currentPersonnel = Array.isArray(resp.personnel) ? resp.personnel : [];
                    updatePersonnelSection();
                  },
                  error: function(){
                    toastr.error('Failed to load personnel.');
                    currentPersonnel = [];
                    updatePersonnelSection();
                  }
                });
              });
            
              // Add Person button (if you want to allow blank additions)
              $('#addPerson').on('click', addEmptyPersonRow);
            
              // Remove Person
              $(document).on('click', '.removePerson', function(){
                $(this).closest('tr').remove();
              });
            
              // Initialize empty
              updatePersonnelSection();
            
            
            
              // ─────────────────────────────────────────────────────────────
              // 2) ANTS CORP Personnel Participating (static consultant list)
              // ─────────────────────────────────────────────────────────────
              var consultantOptions = [
                { name: 'Al Bicker',           email: 'abicker@antscorp.com' },
                { name: 'Albert Chatmon',      email: 'achatmon@antscorp.com' },
                { name: 'Andy Barthakur',      email: 'andy@antscorp.com' },
                { name: 'Anu Barthakur',       email: 'anu@antscorp.com' },
                { name: 'Chuck Hartley',       email: 'chuck@antscorp.com' },
                { name: 'John Cantrell',       email: 'john@antscorp.com' },
                { name: 'Kimerly Jordan',      email: 'kimerly@antscorp.com' },
                { name: 'Pongchaiwat Panadit', email: 'paul@antscorp.com' },
                { name: 'Saitip Kittikulchat', email: 'saitip@antscorp.com' },
                { name: 'Sanjay Barthakur',    email: 'sanjay@antscorp.com' },
                { name: 'Scott Bangert',       email: 'scott@antscorp.com' },
                { name: 'Stephanie Callaghan', email: 'stephanie@antscorp.com' },
                { name: 'Sudeep Rawal',        email: 'sudeep@antscorp.com' },
                { name: 'Thom Kim',            email: 'tkim@antscorp.com' },
                { name: 'Umakanta Mansingh',   email: 'umakanta@antscorp.com' }
              ];
            
              // Build <select> for consultants
              function makeConsultantSelect() {
                var html = '<select name="consultant_name[]" class="form-control consultant-name">'
                         +   '<option value="">-- select name --</option>';
                consultantOptions.forEach(function(u){
                  html += '<option value="' + u.name + '">' + u.name + '</option>';
                });
                html += '</select>';
                return html;
              }
            
              // Append a consultant row
              function addConsultantRow() {
                $('#antscorptable tbody').append(
                  '<tr>' +
                    '<td>' + makeConsultantSelect() + '</td>' +
                    '<td><input type="text"  name="consultant_title[]" class="form-control" value="Consultant"></td>' +
                    '<td><input type="email" name="consultant_email[]" class="form-control consultant-email" readonly></td>' +
                    '<td><button type="button" class="btn btn-sm btn-danger removeConsultant">' +
                         '<i class="fas fa-trash"></i>' +
                         '</button></td>' +
                  '</tr>'
                );
              }
            
              // Bind Add Consultant
              $('#addConsultant').on('click', addConsultantRow);
            
              // Auto-fill email on selection
              $(document).on('change', '.consultant-name', function(){
                var name = $(this).val(),
                    user = consultantOptions.find(function(u){ return u.name === name; }),
                    $row = $(this).closest('tr');
                $row.find('.consultant-email').val(user ? user.email : '');
              });
            
              // Remove consultant row
              $(document).on('click', '.removeConsultant', function(){
                $(this).closest('tr').remove();
              });
            
              // Start empty
              $('#antscorptable tbody').empty();
            });
        </script>
    </body>
</html>