<?php
include 'includes/config.php';
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="text-center mb-5">
                <h1 class="display-4 fw-bold text-primary">Contact Us</h1>
                <p class="lead">Get in touch with us for any inquiries</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-map-marker-alt fa-2x text-primary"></i>
                            </div>
                            <h5>Our Address</h5>
                            <p class="mb-0">
                                Jorpukur Road (Meena Bazar 4th Floor)<br>
                                Joydebpur, Gazipur
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-phone fa-2x text-primary"></i>
                            </div>
                            <h5>Phone Numbers</h5>
                            <p class="mb-0">
                                <a href="tel:01729508210" class="text-decoration-none">01729-508210</a><br>
                                <a href="tel:01610738098" class="text-decoration-none">01610-738098</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card shadow-sm mt-4">
                <div class="card-body">
                    <h4 class="card-title text-primary mb-4">Send us a Message</h4>
                    <form id="contactForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="contact_name" class="form-label">Your Name</label>
                                <input type="text" class="form-control" id="contact_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="contact_phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="contact_phone" required>
                            </div>
                            <div class="col-12">
                                <label for="contact_email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="contact_email">
                            </div>
                            <div class="col-12">
                                <label for="contact_message" class="form-label">Message</label>
                                <textarea class="form-control" id="contact_message" rows="5" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include 'includes/footer.php';
?>