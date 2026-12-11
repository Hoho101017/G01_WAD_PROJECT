<?php

//UI-03

// Start the session if it hasn't been started yet
 if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Service information for the prototype
require_once __DIR__ . '/../includes/db_connect.php';

// Retrieve service information from the database
$sql = "
    SELECT
        cs.SERVICE_ID,
        cs.SERVICE_PRICE,
        cs.SERVICE_TYPE,
        cs.SERVICE_DESCRIPTION,
        rc.SPECIAL_REQUEST,
        dc.INTENSITY_LEVEL,
        mc.WORKER_NUMBER
    FROM cleaning_service cs
    LEFT JOIN regular_cleaning rc
        ON cs.SERVICE_ID = rc.SERVICE_ID
    LEFT JOIN deep_cleaning dc
        ON cs.SERVICE_ID = dc.SERVICE_ID
    LEFT JOIN move_in_out_cleaning mc
        ON cs.SERVICE_ID = mc.SERVICE_ID
    ORDER BY cs.SERVICE_ID ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("SQL Query Error: " . $conn->error);
}

$services = [];
if ($result) {

    while ($row = $result->fetch_assoc()) {

        // Get the service name based on its type
        switch ($row['SERVICE_TYPE']) {

            case 'R':
                $serviceName = 'Regular Cleaning';
                $additionalDetail = $row['SPECIAL_REQUEST'];
                $detailLabel = 'Special Request';
                break;

            case 'D':
                $serviceName = 'Deep Cleaning';
                $additionalDetail = $row['INTENSITY_LEVEL'];
                $detailLabel = 'Intensity Level';
                break;

            case 'M':
                $serviceName = 'Move-in/Move-out Cleaning';
                $additionalDetail = $row['WORKER_NUMBER'];
                $detailLabel = 'Number of Workers';
                break;

            default:
                $serviceName = $row['SERVICE_TYPE'] ?: 'Housekeeping Service';
                $additionalDetail = '';
                $detailLabel = 'Additional Information';
                break;
        }

        $serviceId = $row['SERVICE_ID'];
        $price = $row['SERVICE_PRICE'];

        $services[$serviceId] = [
            'id' => $serviceId,
            'name' => $serviceName,
            'price' => $price,
            'price_label' => $price !== null
                ? 'RM ' . number_format((float)$price, 2)
                : 'Custom',
            'description' => $row['SERVICE_DESCRIPTION'],
            'detail_label' => $detailLabel,
            'detail_value' => $additionalDetail
        ];

    }

}

?>

<!--PROMOTIONAL BANNER-->
<section class="services-banner">
    <img src="assets/images/cleaning-banner.png"
         alt="Housekeeping services"
         class="img-fluid w-100">
</section>

<!-- CLEANING SERVICES -->
<section class="services-section">

    <div class="d-flex flex-wrap justify-content-between
                align-items-center mb-3">

        <div>
            <h2 class="fw-bold">Our Housekeeping Services</h2>

            <p class="text-muted">
                Explore our cleaning services and choose
                the one that suits your needs.
            </p>
        </div>

    </div>

    <!-- SEARCH SERVICES -->

    <form id="serviceSearchForm" class="row g-2 mb-4">

        <div class="col-md-9">

            <input
                type="search"
                id="serviceSearch"
                class="form-control"
                placeholder="Search services..."
                aria-label="Search housekeeping services">

        </div>

        <div class="col-md-3">

            <button type="submit"
                    class="btn btn-primary w-100">

                <i class="bi bi-search"></i>
                Search

            </button>

        </div>

    </form>


    <!-- SERVICE CARDS -->

    <div class="row g-3" id="serviceList">

        <?php if (!empty($services)): ?>

            <?php foreach ($services as $service): ?>

                <!-- Service card with searchable lowercase name and description data attribute-->                
                 <div class="col-12 col-sm-6 col-lg-3 service-item"
                     data-service-name="<?php echo htmlspecialchars(strtolower($service['name'] . ' ' . $service['description'])); ?>">

                    <div class="card h-100 shadow-sm service-card">

                        <div class="card-body d-flex flex-column">

                            <h5 class="card-title fw-bold">

                                <?php echo htmlspecialchars($service['name']); ?>

                            </h5>

                            <p class="text-primary fw-semibold mb-3">

                                <?php echo htmlspecialchars($service['price_label']); ?>

                            </p>


                            <div class="mt-auto d-flex gap-2">

                                <!-- Details Button (Bootstrap modal trigger button) -->
                                <button
                                    type="button"
                                    class="btn btn-outline-primary btn-sm flex-fill"
                                    data-bs-toggle="modal"  
                                    data-bs-target="#serviceDetailsModal"

                                    data-name="<?php echo htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-description="<?php echo htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-price="<?php echo htmlspecialchars($service['price_label'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-detail-label="<?php echo htmlspecialchars($service['detail_label'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-detail-value="<?php echo htmlspecialchars((string)$service['detail_value'], ENT_QUOTES, 'UTF-8'); ?>">

                                    Details

                                </button>

                                <!-- Book Button -->

				                <a href="index.php?page=booking&service_id=<?php echo urlencode((string)$service['id']); ?>"
   					            class="btn btn-primary btn-sm w-100">

    				                Book

				                </a>

                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>
        
        <!--No services available-->
        <?php else: ?> 

            <div class="col-12 text-center py-4">

                <p class="text-muted">
                    No housekeeping services available at the moment.
                </p>

            </div>

        <?php endif; ?>


        <!-- No Search Results -->
        <!-- This message is hidden by default (display: none;) -->
        <div id="noServicesMessage"
             class="col-12 text-center py-4"
             style="display: none;">

            <p class="text-muted">
                No housekeeping services found.
            </p>

        </div>

    </div>

</section>


<!-- SERVICE DETAILS MODAL -->
<!-- Connects this modal directly to
    button's data-bs-target="#serviceDetailsModal" -->
<div class="modal fade"
     id="serviceDetailsModal"
     tabindex="-1"
     aria-labelledby="serviceDetailsTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header text-white"
                 style="background-color: #0284C7;">

                <h5 class="modal-title"
                    id="serviceDetailsTitle">

                    Service Details

                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>

            </div>


            <!-- Modal Body -->
            <div class="modal-body">

                <h5 id="modalServiceName"
                    class="fw-bold mb-3">
                </h5>

                <p id="modalDescription"
                   class="text-muted">
                </p>


                <hr>

                <div class="mb-3">

                    <strong id="modalDetailLabel">Additional Information:</strong>

                    <ul id="modalIncludes"
                        class="mt-2">
                    </ul>

                </div>


                <div>

                    <strong>Price: </strong>

                    <span id="modalPrice"
                          class="text-primary fw-bold">
                    </span>

                </div>

            </div>


            <!-- Modal Footer -->

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                    Close

                </button>

            </div>

        </div>

    </div>

</div>



<!-- JAVASCRIPT -->
<!-- JAVASCRIPT is used to listen for events, filter services, and display modal details -->

<script>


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

</script>
