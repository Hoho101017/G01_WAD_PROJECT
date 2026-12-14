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
                  
                    'rgb(113, 120, 200)'
                    
                ],
                hoverOffset: 4
            }]
        },
        
    }
);