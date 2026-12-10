
const count_bookings_by_service = window.bookingsByServiceChartData.counts;//array from dashboard.php
const label_piechart = window.bookingsByServiceChartData.labels;

for (let i = 0; i < label_piechart.length; i++) {
    if (label_piechart[i] === "R") label_piechart[i] = "Regular Cleaning";
    else if (label_piechart[i] === "D") label_piechart[i] = "Deep Cleaning";
    else if (label_piechart[i] === "M") label_piechart[i] = "Move In/Out Cleaning";
}

const serviceTypeColors = [
    'rgb(99, 237, 255)',
    'rgb(102, 145, 16)',
    'rgb(249, 85, 112)',
    'rgb(206, 108, 204)',
    'rgb(232, 228, 124)',
    'rgb(113, 120, 200)'
];

function getServiceTypeColor(label, index) {
    if (index < serviceTypeColors.length) {
        return serviceTypeColors[index];
    }

    let hash = 0;
    for (let i = 0; i < label.length; i++) {
        hash = (hash * 31 + label.charCodeAt(i)) >>> 0;
    }

    return `hsl(${hash % 360}, 65%, 55%)`;
}

const serviceTypeBackgroundColors = label_piechart.map(getServiceTypeColor);

const bookingsByServicechart = new Chart(
    document.getElementById('chartBookingsByService'),
    {
        type: 'pie',
        data: {
            labels: label_piechart,
            datasets: [{
                label: 'Bookings by Service Type',
                data: count_bookings_by_service,
                backgroundColor: serviceTypeBackgroundColors,
                hoverOffset: 4
            }]
        },
        options: {
            plugins: {
                title: {
                    display: true,
                    text: 'Bookings by Service Type'
                }
            }
        }
    }
);

