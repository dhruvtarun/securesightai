    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

    <script src="https://kit.fontawesome.com/7d7982249e.js" crossorigin="anonymous"></script>
    <script src="assets/particles.js"></script>
    <script>
        window.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('particles-js')) {
                try {
                    particlesJS('particles-js', {
                        particles: {
                            /* Increased count and tighter density for a denser effect */
                            number: {
                                value: 220,
                                density: {
                                    enable: true,
                                    value_area: 400
                                }
                            },
                            color: {
                                value: ['#6be3ff', '#2ee6a7', '#a78bfa']
                            },
                            shape: {
                                type: 'circle'
                            },
                            opacity: {
                                value: 0.6,
                                random: false
                            },
                            size: {
                                value: 2.2,
                                random: true
                            },
                            line_linked: {
                                enable: true,
                                distance: 100,
                                color: '#6be3ff',
                                opacity: 0.28,
                                width: 0.9
                            },
                            move: {
                                enable: true,
                                speed: 1.1,
                                out_mode: 'out'
                            }
                        },
                        interactivity: {
                            events: {
                                onhover: {
                                    enable: true,
                                    mode: 'grab'
                                },
                                onclick: {
                                    enable: false
                                }
                            }
                        },
                        retina_detect: true
                    });
                } catch (e) {
                    console.warn('particles init failed', e);
                }
            }
        });
    </script>