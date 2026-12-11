//JAVASCRIPT 
//JAVASCRIPT is used to listen for events, filter services, and display modal details


// SEARCH SERVICES FUNCTION

document.getElementById('serviceSearchForm')
    .addEventListener('submit', function(event) {

        event.preventDefault();
        filterServices();

    });


document.getElementById('serviceSearch')
    .addEventListener('input', filterServices);

// Without reloading the page
// Filter services based on search input
function filterServices() {

    const searchValue = document
        .getElementById('serviceSearch')
        .value
        .toLowerCase()
        .trim();

    const serviceItems = document.querySelectorAll('.service-item');

    let visibleCount = 0;

    serviceItems.forEach(function(item) {

        const serviceName = item.dataset.serviceName;

        if (serviceName.includes(searchValue)) {

            item.style.display = '';
            visibleCount++;

        } else {

            item.style.display = 'none';

        }

    });


    // Display message when no service matches
    // if visibleCount=0, display=block, else display=none
    document.getElementById('noServicesMessage')
        .style.display = visibleCount === 0 ? 'block' : 'none';

}



// DISPLAY SERVICE DETAILS IN MODAL

// When the modal is triggered, populate it with the service details
// All services share the same modal
const serviceModal = document.getElementById('serviceDetailsModal');

serviceModal.addEventListener('show.bs.modal', function(event) {

    const button = event.relatedTarget;
    const name = button.getAttribute('data-name');
    const description = button.getAttribute('data-description');
    const price = button.getAttribute('data-price');
    const detailLabel = button.getAttribute('data-detail-label');
    const detailValue = button.getAttribute('data-detail-value');


    // Update modal information
    document.getElementById('modalServiceName').textContent = name;
    document.getElementById('modalDescription').textContent = description;
    document.getElementById('modalPrice').textContent = price;
    document.getElementById('modalDetailLabel').textContent = detailLabel + ':';


    // Display included services
    const includesList = document.getElementById('modalIncludes');

    includesList.innerHTML = '';

    // Check if detailValue is not empty or null
    if (detailValue && detailValue.trim() !== '') {

        const listItem = document.createElement('li');
        listItem.textContent = detailValue;
        includesList.appendChild(listItem);

    } else {

        const listItem = document.createElement('li');
        listItem.textContent = 'No additional information available.';
        includesList.appendChild(listItem);

    }

});
