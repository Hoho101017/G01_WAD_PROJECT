
const count_bookings_by_service = window.bookingsByServiceChartData.counts;//array from dashboard.php
const label_piechart = window.bookingsByServiceChartData.labels;

for (let i = 0; i < label_piechart.length; i++) {
    if (label_piechart[i] === "R") label_piechart[i] = "Regular Cleaning";
    else if (label_piechart[i] === "D") label_piechart[i] = "Deep Cleaning";
    else if (label_piechart[i] === "M") label_piechart[i] = "Move In/Out Cleaning";
}


const bookingsByServicechart = new Chart(
    document.getElementById('chartBookingsByService'),
    {
        type: 'pie',
        data: {
            labels: label_piechart,
            datasets: [{
                label: 'Bookings by Service Type',
                data: count_bookings_by_service,
                backgroundColor: [
                    'rgb(99, 237, 255)',
                    'rgb(102, 145, 16)',
                    'rgb(249, 85, 112)'
                ],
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

