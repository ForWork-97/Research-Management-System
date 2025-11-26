// ============================================
// FACULTY RESEARCHER PROFILE - JAVASCRIPT
// ============================================
// This file contains all interactive functionality for the faculty researcher profile page
// All functions are defined in global scope to be accessible from HTML onclick attributes

// ============================================
// MODAL MANAGEMENT FUNCTIONS
// ============================================

/**
 * Opens the "Add Project" modal and initializes cost table with default rows
 * This function is called when user clicks "Add Research Project" button
 */
function openAddProjectModal() {
    console.log('Opening Add Project Modal'); // Debug log
    
    // Show the add project modal by setting display to block
    document.getElementById('addProjectModal').style.display = 'block';
    
    // Get reference to the table body where cost rows will be added
    const tbody = document.getElementById('addProjectCostsTableBody');
    
    // Clear any existing rows from previous modal opens
    tbody.innerHTML = '';
    
    // Add three default cost rows with standard expenditure categories
    addProjectCostRow({item_of_expenditure: 'Personal Services'});
    addProjectCostRow({item_of_expenditure: 'Maintenance and other Operating Expenses'});
    addProjectCostRow({item_of_expenditure: 'Capital Outlay'});
}

/**
 * Opens the "Edit Project" modal and populates form fields with existing project data
 * @param {Object} project - The project object containing all project details
 */
function openEditProjectModal(project) {
    console.log('Opening Edit Project Modal', project); // Debug log
    
    // Get reference to the edit project modal
    const modal = document.getElementById('editProjectModal');
    
    // Get reference to the form inside the modal
    const form = modal.querySelector('form');
    
    // Loop through all project properties and populate matching form fields
    for (let key in project) {
        // If a form field with this name exists, set its value
        if (form[key]) form[key].value = project[key] || '';
    }
    
    // Display the modal
    modal.style.display = 'block';
}

/**
 * Opens the "Add Team Member" modal for a specific project
 * @param {number} projectId - The ID of the project to add a team member to
 */
function openTeamModal(projectId) {
    console.log('Opening Team Modal for project:', projectId); // Debug log
    
    // Set the hidden project_id field so the form knows which project to add member to
    document.getElementById('team_project_id').value = projectId;
    
    // Clear the search input field for fresh start
    document.getElementById('search_faculty').value = '';
    
    // Display the team member modal
    document.getElementById('teamModal').style.display = 'block';
}

/**
 * Opens the "Edit Costs" modal and populates it with existing cost data
 * @param {number} projectId - The ID of the project whose costs are being edited
 * @param {Array} existingCosts - Array of existing cost objects (default: empty array)
 */
function openCostsModal(projectId, existingCosts) {
    console.log('Opening Costs Modal for project:', projectId); // Debug log
    
    // Set default to empty array if not provided
    existingCosts = existingCosts || [];
    
    // Set the hidden project_id field so the form knows which project's costs to update
    document.getElementById('costs_project_id').value = projectId;
    
    // Get reference to the table body where cost rows will be added
    const tbody = document.getElementById('costsTableBody');
    
    // Clear any existing rows
    tbody.innerHTML = '';
    
    // Check if there are existing costs to populate
    if (Array.isArray(existingCosts) && existingCosts.length > 0) {
        // Add a row for each existing cost entry
        existingCosts.forEach(cost => addCostRow(cost));
    } else {
        // If no existing costs, add default rows for common expenditure categories
        addCostRow({item_of_expenditure: 'Personal Services'});
        addCostRow({item_of_expenditure: 'Maintenance and other Operating Expenses'});
        addCostRow({item_of_expenditure: 'Capital Outlay'});
    }
    
    // Display the costs modal
    document.getElementById('costsModal').style.display = 'block';
}

/**
 * Closes all modal windows by setting their display to none
 */
function closeModals() {
    console.log('Closing all modals'); // Debug log
    
    // Select all elements with 'modal' class and hide them
    document.querySelectorAll('.modal').forEach(m => m.style.display = 'none');
}

// Event handler for clicking outside modals - closes modal if background is clicked
// This is set when the page loads
window.onclick = function(e) {
    // Check if the clicked element has the 'modal' class (the background overlay)
    if (e.target.classList.contains('modal')) {
        console.log('Clicked outside modal, closing'); // Debug log
        closeModals();
    }
}

// ============================================
// TAB SWITCHING FUNCTION
// ============================================

/**
 * Switches between tabs in project cards (Team tab vs Costs tab)
 * @param {Event} event - The click event from the tab button
 * @param {string} tabId - The ID of the tab content to show
 */
function switchTab(event, tabId) {
    console.log('Switching to tab:', tabId); // Debug log
    
    // Find the parent project card element
    const parent = event.target.closest('.project-card');
    
    // Remove 'active' class from all tabs in this project card
    parent.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    
    // Remove 'active' class from all tab contents in this project card
    parent.querySelectorAll('.tab-content').forEach(tc => tc.classList.remove('active'));
    
    // Add 'active' class to the clicked tab button
    event.target.classList.add('active');
    
    // Add 'active' class to the corresponding tab content to display it
    document.getElementById(tabId).classList.add('active');
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

/**
 * Escapes HTML special characters to prevent XSS attacks
 * Converts potentially dangerous characters to their HTML entity equivalents
 * @param {*} val - The value to sanitize
 * @returns {string} - The sanitized string safe for HTML insertion
 */
function safeValue(val) {
    // Return empty string if value is null or undefined
    if (val === null || val === undefined) return '';
    
    // Convert to string and escape HTML special characters
    return String(val).replace(/&/g, '&amp;')      // Escape ampersands
                     .replace(/</g, '&lt;')         // Escape less-than signs
                     .replace(/>/g, '&gt;')         // Escape greater-than signs
                     .replace(/"/g, '&quot;')       // Escape double quotes
                     .replace(/'/g, '&#39;');       // Escape single quotes
}

// ============================================
// TABLE ROW MANAGEMENT FUNCTIONS
// ============================================

/**
 * Adds a new cost row to the "Add Project" modal cost table
 * Creates a complete row with all funding source columns and inputs
 * @param {Object} data - Object containing cost data to pre-fill (default: empty object)
 */
function addProjectCostRow(data) {
    // Set default to empty object if not provided
    data = data || {};
    
    console.log('Adding project cost row'); // Debug log
    
    // Get reference to the table body in add project modal
    const tbody = document.getElementById('addProjectCostsTableBody');
    
    // Insert a new row at the end of the table
    const row = tbody.insertRow();
    
    // Sanitize all values to prevent XSS attacks
    const expenditure = safeValue(data.item_of_expenditure);
    const instFund = data.institution_fund || '';
    const govFund = data.government_fund || '';
    const govSource = safeValue(data.government_fund_source);
    const privFund = data.private_fund || '';
    const privSource = safeValue(data.private_fund_source);
    const forFund = data.foreign_fund || '';
    const forSource = safeValue(data.foreign_fund_source);
    const othFund = data.other_sources || '';
    const othSource = safeValue(data.other_sources_name);
    
    // Build the HTML for the row with all input fields
    // Each column has inputs for amount and source (where applicable)
    row.innerHTML = `
        <td>
            <input type="text" name="expenditure[]" value="${expenditure}" 
                   placeholder="e.g., Personal Services">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="institution_fund[]" 
                   value="${instFund}" placeholder="0.00">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="government_fund[]" 
                   value="${govFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="government_fund_source[]" value="${govSource}" 
                   placeholder="Specify source (e.g., DOST)">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="private_fund[]" 
                   value="${privFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="private_fund_source[]" value="${privSource}" 
                   placeholder="Specify source">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="foreign_fund[]" 
                   value="${forFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="foreign_fund_source[]" value="${forSource}" 
                   placeholder="Specify source">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="other_sources[]" 
                   value="${othFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="other_sources_name[]" value="${othSource}" 
                   placeholder="Specify source">
        </td>
        <td style="text-align:center;">
            <button type="button" class="btn btn-danger btn-sm" 
                    onclick="removeProjectCostRow(this)" title="Remove this row">
                <i class="fa fa-trash"></i>
            </button>
        </td>
    `;
}

/**
 * Adds a new cost row to the "Edit Costs" modal
 * Similar to addProjectCostRow but for the edit modal
 * @param {Object} data - Object containing cost data to pre-fill (default: empty object)
 */
function addCostRow(data) {
    // Set default to empty object if not provided
    data = data || {};
    
    console.log('Adding cost row'); // Debug log
    
    // Get reference to the table body in edit costs modal
    const tbody = document.getElementById('costsTableBody');
    
    // Insert a new row at the end of the table
    const row = tbody.insertRow();
    
    // Sanitize all values to prevent XSS attacks
    const expenditure = safeValue(data.item_of_expenditure);
    const instFund = data.institution_fund || '';
    const govFund = data.government_fund || '';
    const govSource = safeValue(data.government_fund_source);
    const privFund = data.private_fund || '';
    const privSource = safeValue(data.private_fund_source);
    const forFund = data.foreign_fund || '';
    const forSource = safeValue(data.foreign_fund_source);
    const othFund = data.other_sources || '';
    const othSource = safeValue(data.other_sources_name);
    
    // Build the HTML for the row with all input fields
    // Note: expenditure field is required in this version
    row.innerHTML = `
        <td>
            <input type="text" name="expenditure[]" value="${expenditure}" 
                   placeholder="e.g., Personal Services" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="institution_fund[]" 
                   value="${instFund}" placeholder="0.00">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="government_fund[]" 
                   value="${govFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="government_fund_source[]" value="${govSource}" 
                   placeholder="Specify source (e.g., DOST)">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="private_fund[]" 
                   value="${privFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="private_fund_source[]" value="${privSource}" 
                   placeholder="Specify source">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="foreign_fund[]" 
                   value="${forFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="foreign_fund_source[]" value="${forSource}" 
                   placeholder="Specify source">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="other_sources[]" 
                   value="${othFund}" placeholder="0.00" style="margin-bottom:4px;">
            <input type="text" name="other_sources_name[]" value="${othSource}" 
                   placeholder="Specify source">
        </td>
        <td style="text-align:center;">
            <button type="button" class="btn btn-danger btn-sm" 
                    onclick="removeCostRow(this)" title="Remove this row">
                <i class="fa fa-trash"></i>
            </button>
        </td>
    `;
}

/**
 * Removes a cost row from the "Add Project" modal cost table
 * @param {HTMLElement} button - The delete button element that was clicked
 */
function removeProjectCostRow(button) {
    console.log('Removing project cost row'); // Debug log
    
    // Find the parent <tr> element and remove it from the table
    const row = button.closest('tr');
    row.remove();
}

/**
 * Removes a cost row from the "Edit Costs" modal, with validation
 * Ensures at least one row remains in the table
 * @param {HTMLElement} button - The delete button element that was clicked
 */
function removeCostRow(button) {
    console.log('Removing cost row'); // Debug log
    
    // Find the parent <tr> element
    const row = button.closest('tr');
    
    // Find the parent <tbody> to check row count
    const tbody = row.parentElement;
    
    // Prevent deletion if this is the last row
    if (tbody.rows.length === 1) {
        alert('You must have at least one expenditure item.');
        return;
    }
    
    // Confirm deletion with user
    if (confirm('Remove this expenditure item?')) {
        row.remove();
    }
}

// ============================================
// AJAX HELPER FUNCTION
// ============================================

/**
 * Generic AJAX form submission handler using Fetch API
 * Submits form data to the current page and handles JSON response
 * @param {HTMLFormElement} form - The form element to submit
 * @param {Function} callback - Function to call with the parsed JSON response
 */
function ajaxForm(form, callback) {
    console.log('Submitting form via AJAX'); // Debug log
    
    // Create FormData object from the form element
    // This automatically gathers all form inputs and their values
    const fd = new FormData(form);
    
    // Send POST request to current page URL
    fetch(location.href, { 
        method: 'POST', 
        body: fd 
    })
    // Get response as text first (in case of JSON parse errors)
    .then(response => response.text())
    // Try to parse response as JSON
    .then(text => {
        console.log('Server response:', text); // Debug log
        try {
            // Attempt to parse the text as JSON
            return JSON.parse(text);
        } catch (e) {
            // If parsing fails, log the error and raw response for debugging
            console.error('JSON Parse Error:', e);
            console.error('Response text:', text);
            throw new Error('Server returned invalid JSON. Check console for details.');
        }
    })
    // Pass parsed data to the callback function
    .then(data => {
        console.log('Parsed response:', data); // Debug log
        callback(data);
    })
    // Handle any errors that occurred during the process
    .catch(err => {
        console.error('AJAX Error:', err);
        alert('Error: ' + err.message + '\n\nCheck browser console (F12) for details.');
    });
}

// ============================================
// DELETE FUNCTIONS
// ============================================

/**
 * Deletes a research project after user confirmation
 * This also deletes all associated team members and cost data
 * @param {number} id - The ID of the project to delete
 */
function deleteProject(id) {
    console.log('Attempting to delete project:', id); // Debug log
    
    // Ask user to confirm deletion
    if (confirm('Are you sure you want to delete this research project? This will also delete all team members and cost data.')) {
        // Create FormData for the delete request
        const fd = new FormData();
        fd.append('action', 'delete_project');
        fd.append('id', id);
        
        // Send POST request to delete the project
        fetch(location.href, { method: 'POST', body: fd })
        // Parse response as JSON
        .then(r => r.json())
        .then(res => {
            console.log('Delete project response:', res); // Debug log
            
            // Check if deletion was successful
            if (res.success) {
                alert('Research project deleted successfully!');
                location.reload();
            } else {
                alert('Error: ' + (res.error || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('Delete error:', err);
            alert('Error deleting project: ' + err.message);
        });
    }
}

/**
 * Removes a team member from a project after user confirmation
 * This also removes the project from the team member's profile
 * @param {number} teamId - The ID of the team member record to delete
 * @param {number} projectId - The ID of the project the member belongs to
 */
function deleteTeam(teamId, projectId) {
    console.log('Attempting to delete team member:', teamId, 'from project:', projectId); // Debug log
    
    // Ask user to confirm removal
    if (confirm('Are you sure you want to remove this team member? This will also remove the project from their profile.')) {
        // Create FormData for the delete request
        const fd = new FormData();
        fd.append('action', 'delete_team');
        fd.append('id', teamId);
        fd.append('project_id', projectId);
        
        // Send POST request to remove the team member
        fetch(location.href, { method: 'POST', body: fd })
        // Parse response as JSON
        .then(r => r.json())
        .then(res => {
            console.log('Delete team response:', res); // Debug log
            
            // Check if removal was successful
            if (res.success) {
                alert('Team member removed successfully!');
                location.reload();
            } else {
                alert('Error: ' + (res.error || 'Unknown error'));
            }
        })
        .catch(err => {
            console.error('Delete error:', err);
            alert('Error removing team member: ' + err.message);
        });
    }
}

// ============================================
// FORM SUBMISSION HANDLERS
// These are initialized when the DOM is ready
// ============================================

/**
 * Initialize form event handlers when DOM is fully loaded
 * This ensures all form elements exist before we try to attach handlers
 */
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, attaching form handlers'); // Debug log
    
    // ============================================
    // ADD PROJECT FORM HANDLER
    // ============================================
    
    /**
     * Handles submission of the "Add Project" form
     * Validates input and sends project data via AJAX
     */
    const addProjectForm = document.getElementById('addProjectForm');
    if (addProjectForm) {
        addProjectForm.onsubmit = function(e) {
            console.log('Add project form submitted'); // Debug log
            
            // Prevent default form submission (which would reload the page)
            e.preventDefault();
            
            // Get and trim the project title
            const title = e.target.title.value.trim();
            
            // Validate that title is not empty
            if (!title) {
                alert('Please enter a project title.');
                return;
            }
            
            // Submit form via AJAX
            ajaxForm(e.target, function(res) {
                // Check if server reported success
                if (res.success) {
                    // Build success message
                    let msg = 'Research project added successfully!';
                    
                    // Add info about saved costs if any
                    if (res.costs_saved > 0) {
                        msg += ' ' + res.costs_saved + ' cost item(s) saved.';
                    }
                    
                    // Show success message and reload page to show new data
                    alert(msg);
                    location.reload();
                } else {
                    // Show error message from server
                    alert('Error: ' + (res.error || 'Unknown error'));
                }
            });
        };
    }
    
    // ============================================
    // EDIT PROJECT FORM HANDLER
    // ============================================
    
    /**
     * Handles submission of the "Edit Project" form
     * Updates existing project data via AJAX
     */
    const editProjectForm = document.getElementById('editProjectForm');
    if (editProjectForm) {
        editProjectForm.onsubmit = function(e) {
            console.log('Edit project form submitted'); // Debug log
            
            // Prevent default form submission
            e.preventDefault();
            
            // Submit form via AJAX
            ajaxForm(e.target, function(res) {
                // Check if update was successful
                if (res.success) {
                    alert('Research project updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (res.error || 'Unknown error'));
                }
            });
        };
    }
    
    // ============================================
    // TEAM FORM HANDLER
    // ============================================
    
    /**
     * Handles submission of the "Add Team Member" form
     * Searches for faculty member and adds them to the project team
     */
    const teamForm = document.getElementById('teamForm');
    if (teamForm) {
        teamForm.onsubmit = function(e) {
            console.log('Team form submitted'); // Debug log
            
            // Prevent default form submission
            e.preventDefault();
            
            // Get and trim the search value
            const searchValue = document.getElementById('search_faculty').value.trim();
            
            // Validate that search field is not empty
            if (!searchValue) {
                alert('Please enter a faculty number, name, or email to search');
                return;
            }
            
            // Submit form via AJAX
            ajaxForm(e.target, function(res) {
                // Check if team member was added successfully
                if (res.success) {
                    // Show custom message from server or default message
                    alert(res.message || 'Team member added successfully and project linked to their profile!');
                    location.reload();
                } else {
                    // Show error message (e.g., "Faculty member not found")
                    alert('Error: ' + (res.error || 'Unknown error'));
                }
            });
        };
    }
    
    // ============================================
    // COSTS FORM HANDLER
    // ============================================
    
    /**
     * Handles submission of the "Edit Costs" form
     * Validates that at least one cost entry has funding, then saves
     */
    const costsForm = document.getElementById('costsForm');
    if (costsForm) {
        costsForm.onsubmit = function(e) {
            console.log('Costs form submitted'); // Debug log
            
            // Prevent default form submission
            e.preventDefault();
            
            // Get all expenditure name inputs
            const expenditures = document.querySelectorAll('#costsTableBody input[name="expenditure[]"]');
            
            // Flag to track if any valid data exists
            let hasValidData = false;
            
            // Loop through each expenditure row to check for funding amounts
            expenditures.forEach(function(input, index) {
                // Get the expenditure name
                const expValue = input.value.trim();
                
                // Skip empty expenditure names
                if (expValue === '') return;
                
                // Get reference to the table body
                const tbody = document.getElementById('costsTableBody');
                
                // Parse all funding amounts for this row (default to 0 if empty)
                const instFund = parseFloat(tbody.querySelectorAll('input[name="institution_fund[]"]')[index].value) || 0;
                const govFund = parseFloat(tbody.querySelectorAll('input[name="government_fund[]"]')[index].value) || 0;
                const privFund = parseFloat(tbody.querySelectorAll('input[name="private_fund[]"]')[index].value) || 0;
                const forFund = parseFloat(tbody.querySelectorAll('input[name="foreign_fund[]"]')[index].value) || 0;
                const othFund = parseFloat(tbody.querySelectorAll('input[name="other_sources[]"]')[index].value) || 0;
                
                // If any funding amount is greater than 0, mark as valid
                if (instFund > 0 || govFund > 0 || privFund > 0 || forFund > 0 || othFund > 0) {
                    hasValidData = true;
                }
            });
            
            // Validate that at least one row has funding data
            if (!hasValidData) {
                alert('Please add at least one expenditure item with funding amount.');
                return;
            }
            
            // Submit form via AJAX
            ajaxForm(e.target, function(res) {
                // Check if costs were saved successfully
                if (res.success) {
                    // Build success message with count of saved items
                    alert('Project costs saved successfully!' + (res.saved_count ? ' (' + res.saved_count + ' items saved)' : ''));
                    location.reload();
                } else {
                    alert('Error: ' + (res.error || 'Unknown error occurred'));
                }
            });
        };
    }
    
    console.log('All form handlers attached successfully'); // Debug log
    
}); // End of DOMContentLoaded

console.log('facultyresearcherprofilescript.js loaded successfully'); // Debug log at the end of file
