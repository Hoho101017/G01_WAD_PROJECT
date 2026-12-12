const count_bookings_week = window.bookingsWeekChartData.counts;//array from dashboard.php
const label_barchart = window.bookingsWeekChartData.labels;



const bookingsWeekchart = new Chart(
    document.getElementById('chartBookingsWeek'),
    {
        type: 'bar',
        data: {
            labels: label_barchart,
            datasets: [{
                label: 'Bookings for the past week',
                data: count_bookings_week,
                backgroundColor: [
                    'rgb(99, 237, 255)',
                    'rgb(102, 145, 16)',
                    'rgb(249, 85, 112)',
                    'rgb(206, 108, 204)',
                    'rgb(232, 228, 124)',
                    'rgb(113, 120, 200)',
                    'rgb(103, 76, 50)',
                ],
                hoverOffset: 4
            }]
        },
        options: {
            plugins: {
                title: {
                    display: true,
                    text: 'Bookings for the past week'
                }
            }
        }
    }
);