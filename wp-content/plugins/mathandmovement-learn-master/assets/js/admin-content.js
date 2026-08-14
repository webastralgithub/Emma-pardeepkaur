document.addEventListener('DOMContentLoaded', function() {
    setInterval(function() {
       
        show_checkbox_for_delete();  
        add_select_all_checkbox();
   
        const nextButton = document.querySelector('.h5p-pagination button');
        // Event listener for the next button click
        nextButton.addEventListener('click', function() {
            setTimeout(function() {
                show_checkbox_for_delete();                
                }, 2000);
        });
        
    }, 2000);

    setInterval(function() {
        const searchBar = document.querySelector('.h5p-data-view input[type="text"]');
        searchBar.addEventListener('keyup', function(event) {
            setTimeout(function() {
                show_checkbox_for_delete();
            }, 3000);
        });
   }, 4000);
}); 



function show_checkbox_for_delete(){

const existingButton = document.querySelector('.h5p-data-view .bulk-delete-contents');

        if (!existingButton) {
            const newButton = document.createElement('button');
            newButton.textContent = 'Bulk delete';
            newButton.classList.add('button');
            newButton.classList.add('bulk-delete-contents');

            // Find the table element
            const contentLists = document.querySelector('.h5p-data-view table');

            // Insert the button before the table
            contentLists.parentNode.insertBefore(newButton, contentLists);

        } 
                // Find the H5P content list container
                const contentList = document.querySelector('.h5p-data-view table.wp-list-table tbody');

                // Get all content list items
                const contentItems = contentList.querySelectorAll('tr');

                // Loop through each content item
                contentItems.forEach(function(item) {
                    // Get the ID from the table row
                    const id = item.querySelector('td:nth-child(6)').innerText;

                    // Create a checkbox element
                    const alreadycheckbox = item.querySelector('input[type="checkbox"]');
                    if(!alreadycheckbox){
                        const checkbox = document.createElement('input');
                        checkbox.type = 'checkbox';
                        checkbox.name = 'h5p-content-checkbox'; // Set a name for the checkbox
                        checkbox.dataset.id = id; // Store the ID as a data attribute

                        // Create a cell for the checkbox
                        const checkboxCell = document.createElement('td');
                        checkboxCell.appendChild(checkbox);

                        // Insert the checkbox cell as the first cell in the row
                        item.insertBefore(checkboxCell, item.firstElementChild);
                    }
                   
                });

    const existingButtonnew = document.querySelector('.h5p-data-view .bulk-delete-contents');

    //delete button functionality 
    existingButtonnew.addEventListener('click', function() {

        const checkedIds = [];
        // Find all checkboxes that are checked
        const checkedCheckboxes = document.querySelectorAll('input[name="h5p-content-checkbox"]:checked');

        // Loop through the checked checkboxes and delete their respective rows
        checkedCheckboxes.forEach(function(checkbox) {	
            const row = checkbox.closest('tr');
            if (row) {
                row.remove(); // Remove the row from the table

                // Retrieve the data-id attribute and store it in the array
                const dataId = checkbox.dataset.id;
                checkedIds.push(dataId);
            }
        });

        jQuery.ajax({
            type : "Post",
            dataType : "json",
            url : "/wp-admin/admin-ajax.php",
            data : {action: "delete_content", "delete_id": checkedIds},
            success: function(response) {
                alert('Seleted data Deleted Successfully');
                }
        });
    });
}


function add_select_all_checkbox(){

const existingButton = document.querySelector('.h5p-data-view table.wp-list-table thead tr #selectAllCheckbox');

if (!existingButton) {
const headerRow = document.querySelector('.h5p-data-view table.wp-list-table thead tr');

// Create a checkbox element
const checkbox = document.createElement('input');
checkbox.setAttribute('type', 'checkbox');
checkbox.setAttribute('id', 'selectAllCheckbox');

// Create a label for the checkbox
const label = document.createElement('label');
label.setAttribute('for', 'selectAllCheckbox');

// Create a table cell for the checkbox
const checkboxCell = document.createElement('th');
checkboxCell.appendChild(checkbox);

// Add the checkbox cell to the header row
headerRow.insertBefore(checkboxCell, headerRow.firstElementChild);

}

const selectButton = document.querySelector('.h5p-data-view table.wp-list-table thead tr #selectAllCheckbox');
// Function to handle the 'Select All' functionality
selectButton.addEventListener('change', function() {
const checkboxes = document.querySelectorAll('table tbody input[type="checkbox"]');
checkboxes.forEach((cb) => {
    cb.checked = this.checked;
});
});  

}