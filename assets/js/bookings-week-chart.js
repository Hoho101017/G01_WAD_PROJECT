const count_bookings_week = window.bookingsWeekChartData.counts;//array from dashboard.php
const label_barchart = window.bookingsWeekChartData.labels;



const bookingsWeekchart = new Chart(
    document.getElementById('chartBookingsWeek'),
    {
        type: 'bar',
        data: {
            labels: label_barchart,
            datasets: [{
                label: 'Bookings per day',
                data: count_bookings_week,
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
                    text: 'Bookings per day'
                }
            }
        }
    }
);