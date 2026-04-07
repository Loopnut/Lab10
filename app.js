document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.analyticsData !== 'undefined') {
        const revenueCtx = document.getElementById('revenueChart');
        const categoryCtx = document.getElementById('categoryChart');
        const ordersCtx = document.getElementById('ordersChart');
        const monthlyCtx = document.getElementById('monthlyChart');

        if (revenueCtx) {
            const labels = window.analyticsData.revenue.map(function (item) {
                return String(item.year);
            });
            const values = window.analyticsData.revenue.map(function (item) {
                return Number(item.total_revenue);
            });

            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Total Revenue',
                        data: values,
                        fill: true,
                        borderColor: 'rgba(59, 130, 246, 0.95)',
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        tension: 0.3,
                        pointRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '$' + Number(context.parsed.y).toLocaleString(undefined, {maximumFractionDigits: 2});
                                }
                            }
                        }
                    }
                }
            });
        }

        if (monthlyCtx) {
            const labels = window.analyticsData.monthly.map(function (item) {
                return item.month;
            });
            const values = window.analyticsData.monthly.map(function (item) {
                return Number(item.revenue);
            });

            new Chart(monthlyCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Monthly Revenue',
                        data: values,
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '$' + Number(context.parsed.y).toLocaleString(undefined, {maximumFractionDigits: 2});
                                }
                            }
                        }
                    }
                }
            });
        }

        const productRevenueCtx = document.getElementById('productRevenueChart');
        if (productRevenueCtx) {
            const labels = window.analyticsData.productRevenue.map(function (item) {
                return item.ProductName;
            });
            const values = window.analyticsData.productRevenue.map(function (item) {
                return Number(item.revenue);
            });

            new Chart(productRevenueCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Product Revenue',
                        data: values,
                        backgroundColor: 'rgba(139, 92, 246, 0.8)',
                        borderColor: 'rgba(139, 92, 246, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    scales: {
                        x: {
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '$' + Number(context.parsed.x).toLocaleString(undefined, {maximumFractionDigits: 2});
                                }
                            }
                        }
                    }
                }
            });
        }

        const topCustomersCtx = document.getElementById('topCustomersChart');
        if (topCustomersCtx) {
            const labels = window.analyticsData.topCustomers.map(function (item) {
                return item.CompanyName;
            });
            const values = window.analyticsData.topCustomers.map(function (item) {
                return Number(item.total_spent);
            });

            new Chart(topCustomersCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Total Spent',
                        data: values,
                        backgroundColor: 'rgba(236, 72, 153, 0.8)',
                        borderColor: 'rgba(236, 72, 153, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    scales: {
                        x: {
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '$' + Number(context.parsed.x).toLocaleString(undefined, {maximumFractionDigits: 2});
                                }
                            }
                        }
                    }
                }
            });
        }

        if (categoryCtx) {
            const labels = window.analyticsData.categories.map(function (item) {
                return item.CategoryName;
            });
            const values = window.analyticsData.categories.map(function (item) {
                return Number(item.ProductCount);
            });

            new Chart(categoryCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Products per Category',
                        data: values,
                        backgroundColor: 'rgba(26, 115, 232, 0.8)',
                        borderColor: 'rgba(26, 115, 232, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        }

        if (ordersCtx) {
            const labels = window.analyticsData.orders.map(function (item) {
                return item.ShipCountry || 'Unknown';
            });
            const values = window.analyticsData.orders.map(function (item) {
                return Number(item.OrderCount);
            });

            new Chart(ordersCtx, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Orders by Country',
                        data: values,
                        backgroundColor: [
                            'rgba(26, 115, 232, 0.8)',
                            'rgba(75, 192, 192, 0.8)',
                            'rgba(255, 205, 86, 0.8)',
                            'rgba(255, 99, 132, 0.8)',
                            'rgba(153, 102, 255, 0.8)',
                            'rgba(54, 162, 235, 0.8)',
                            'rgba(201, 203, 207, 0.8)'
                        ],
                        borderColor: 'rgba(255,255,255,0.8)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true
                }
            });
        }
    }

    if (typeof window.calendarEvents !== 'undefined') {
        const calendarEl = document.getElementById('fullCalendar');
        if (calendarEl && typeof FullCalendar !== 'undefined') {
            new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: window.calendarEvents,
                height: 'auto',
                eventDidMount: function (info) {
                    if (info.event.extendedProps && info.event.extendedProps.shipCountry) {
                        const country = info.event.extendedProps.shipCountry;
                        info.el.setAttribute('title', country);
                    }
                }
            }).render();
        }
    }
});
