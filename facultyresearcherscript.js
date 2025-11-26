/**
 * ============================================================================
 * Faculty Researcher Actions Menu Handler
 * ============================================================================
 * 
 * This script manages dropdown action menus for faculty researcher records.
 * Note: With the new button design (btn-view, btn-delete), this dropdown 
 * functionality is deprecated but kept for backward compatibility.
 * 
 * Features:
 * - Toggle dropdown menus on action button clicks
 * - Close all menus when clicking outside
 * - Prevent menu closure when clicking inside the menu
 * 
 * @author Your Name
 * @version 1.0
 * ============================================================================
 */

/**
 * ============================================================================
 * ACTION BUTTON CLICK HANDLER
 * ============================================================================
 * 
 * Handles clicks on the three-dot action menu buttons (⋮) in each table row.
 * When clicked, it:
 * 1. Closes any other open menus
 * 2. Opens the menu for the clicked button
 * 3. Prevents the click from bubbling up to parent elements
 */

// Select all elements with class 'action-btn' (the three-dot menu buttons)
// querySelectorAll returns a NodeList of all matching elements
document.querySelectorAll('.action-btn').forEach(btn => {
    
    /**
     * Add click event listener to each action button
     * 
     * @param {Event} e - The click event object
     */
    btn.addEventListener('click', function(e) {
        
        /**
         * Stop the event from bubbling up to parent elements
         * This prevents the document-level click listener (below) from
         * immediately closing the menu we're about to open
         */
        e.stopPropagation();
        
        /**
         * STEP 1: Close all currently open action menus
         * This ensures only one menu is visible at a time for better UX
         */
        document.querySelectorAll('.actions-menu').forEach(menu => {
            menu.style.display = 'none';
        });
        
        /**
         * STEP 2: Open the actions menu for this specific button
         * 
         * DOM Structure:
         * <div class="actions">
         *   <button class="action-btn">⋮</button>  ← this
         *   <div class="actions-menu">...</div>     ← nextElementSibling
         * </div>
         * 
         * nextElementSibling gets the next sibling element in the DOM tree
         * which should be the .actions-menu div
         */
        this.nextElementSibling.style.display = 'block';
    });
});

/**
 * ============================================================================
 * DOCUMENT CLICK HANDLER (Close Menus on Outside Click)
 * ============================================================================
 * 
 * This event listener is attached to the entire document.
 * When the user clicks anywhere on the page, all action menus are closed.
 * 
 * Why this works:
 * - If you click on an action button, e.stopPropagation() prevents this from firing
 * - If you click anywhere else, this fires and closes all menus
 * - This creates an intuitive "click outside to close" behavior
 */
document.addEventListener('click', () => {
    
    /**
     * Close all action menus by hiding them
     * This is triggered when clicking anywhere outside the action buttons
     */
    document.querySelectorAll('.actions-menu').forEach(menu => {
        menu.style.display = 'none';
    });
});

/**
 * ============================================================================
 * OPTIONAL ENHANCEMENT: Prevent Menu Close on Menu Click
 * ============================================================================
 * 
 * Uncomment this block if you want the menu to stay open when clicking
 * inside the menu itself (useful if you have links or buttons in the menu
 * that need multiple clicks)
 */

/*
document.querySelectorAll('.actions-menu').forEach(menu => {
    menu.addEventListener('click', function(e) {
        // Prevent clicks inside the menu from bubbling up to document
        // This keeps the menu open when interacting with menu items
        e.stopPropagation();
    });
});
*/

/**
 * ============================================================================
 * KEYBOARD ACCESSIBILITY ENHANCEMENT (Optional)
 * ============================================================================
 * 
 * Uncomment to add ESC key support to close all menus
 */

/*
document.addEventListener('keydown', function(e) {
    // Check if ESC key was pressed (keyCode 27 or key 'Escape')
    if (e.key === 'Escape' || e.keyCode === 27) {
        // Close all action menus
        document.querySelectorAll('.actions-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    }
});
*/

/**
 * ============================================================================
 * NOTES FOR DEVELOPERS
 * ============================================================================
 * 
 * 1. NEW BUTTON DESIGN:
 *    The page now uses direct action buttons (btn-view, btn-delete) instead
 *    of dropdown menus. This script is maintained for backward compatibility.
 * 
 * 2. HTML STRUCTURE REQUIREMENT:
 *    This script expects the following HTML structure:
 *    <div class="actions">
 *        <button class="action-btn">⋮</button>
 *        <div class="actions-menu">
 *            <button>View</button>
 *            <button>Edit</button>
 *            <button>Delete</button>
 *        </div>
 *    </div>
 * 
 * 3. ALTERNATIVE APPROACH:
 *    Consider removing this script if you're fully using the new button design
 *    and no longer need dropdown menus.
 * 
 * 4. BROWSER COMPATIBILITY:
 *    - querySelectorAll: All modern browsers
 *    - forEach: All modern browsers (IE11+)
 *    - addEventListener: All browsers
 *    - nextElementSibling: All modern browsers
 * 
 * 5. PERFORMANCE:
 *    This script is lightweight and has minimal performance impact.
 *    Event listeners are efficiently managed with event delegation principles.
 * 
 * ============================================================================
 */
