/**
 * Faculty Researcher Form Script
 * Handles dynamic addition of educational background rows
 */

/**
 * Adds a new education entry row to the form
 * This function dynamically creates a new education row with fields for:
 * - Degree Program/Specialization
 * - College/University
 * - Thesis/Dissertation status
 * - Year Graduated
 * - Remove button
 */
function addEduRow() {
    // Create a new div element for the education row
    const div = document.createElement('div');
    div.className = 'edu-row';
    
    // Set the HTML content for the new education row
    // Uses array notation (edu_degree[], edu_uni[], etc.) to submit multiple values
    div.innerHTML = `
        <div class="row">
            <div class="col">
                <label>Degree Program / Specialization</label>
                <input type="text" name="edu_degree[]" placeholder="e.g., PhD in Computer Science">
            </div>
            <div class="col">
                <label>College / University</label>
                <input type="text" name="edu_uni[]" placeholder="e.g., University of the Philippines">
            </div>
        </div>
        <div class="row">
            <div class="col">
                <label>Has Thesis or Dissertation?</label>
                <select name="edu_thesis[]">
                    <option value="Yes">Yes</option>
                    <option value="No" selected>No</option>
                </select>
            </div>
            <div class="col">
                <label>Year Graduated</label>
                <input type="text" name="edu_year[]" placeholder="e.g., 2020">
            </div>
            <div class="col" style="display: flex; align-items: flex-end;">
                <button type="button" class="remove-row" onclick="this.closest('.edu-row').remove()">
                    <i class="fa fa-trash"></i> Remove
                </button>
            </div>
        </div>
    `;
    
    // Append the new education row to the eduRows container
    document.getElementById('eduRows').appendChild(div);
}
