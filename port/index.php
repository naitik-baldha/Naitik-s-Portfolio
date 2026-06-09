<?php
/**
 * Main Dynamic Portfolio Page - Naitik S. Baldha
 * User Panel UI loading DB dynamic sections.
 */

// Initialize DB and Header
require_once 'includes/header.php';

// Initialize Visitor Tracking
require_once 'includes/tracker.php';

// Generate Math Captcha variables
$n1 = rand(1, 9);
$n2 = rand(1, 9);
$_SESSION['math_captcha_sum'] = $n1 + $n2;

// Fetch Skills, Experience, Future Projects, and Social links directly in PHP
// (Projects, Certificates, and Resources are loaded via AJAX dynamically to support search & pagination)
try {
    $skills = $pdo->query("SELECT * FROM skills ORDER BY name ASC")->fetchAll();
    $experiences = $pdo->query("SELECT * FROM experiences ORDER BY id DESC")->fetchAll();
    $future_projects = $pdo->query("SELECT * FROM future_projects ORDER BY id DESC")->fetchAll();
    $social_links = $pdo->query("SELECT * FROM social_links ORDER BY platform_name ASC")->fetchAll();
    
    // Fetch profile shape
    $img_shape = $settings['profile_image_shape'] ?? 'circle';
    $shape_class = 'profile-shape-circle';
    if ($img_shape === 'square') $shape_class = 'profile-shape-square';
    if ($img_shape === 'hexagon') $shape_class = 'profile-shape-hexagon';
    if ($img_shape === 'frame') $shape_class = 'profile-shape-frame';
    
    // Fetch profile bio
    $bio = $profile['bio'] ?? $settings['about_intro'] ?? 'Student, Developer & Cyber Security Learner.';
    
    // Fetch published blogs count
    $published_blogs_count = $pdo->query("SELECT COUNT(*) FROM blogs WHERE status = 'Published'")->fetchColumn();
    
    // Parse subtitle for typing effect
    $subtitleStr = $profile['subtitle'] ?? 'Student • Developer • Cyber Security Learner • Problem Solver';
    $words = preg_split('/\s*[•,|;]\s*/', $subtitleStr);
    $words = array_filter(array_map('trim', $words));
    if (empty($words)) {
        $words = ['Student', 'Developer', 'Cyber Security Learner', 'Problem Solver'];
    }
    
} catch (PDOException $e) {
    // Graceful fallback
    $skills = [];
    $experiences = [];
    $future_projects = [];
    $social_links = [];
    $bio = 'Student, Developer & Cyber Security Learner.';
    $words = ['Student', 'Developer', 'Cyber Security Learner', 'Problem Solver'];
    $published_blogs_count = 0;
}
?>
<script>
window.portfolioSubtitleWords = <?php echo json_encode(array_values($words)); ?>;
</script>

<!-- Hero Section -->
<?php 
$hero_bg = $settings['hero_bg_image'] ?? '';
$hero_style = 'min-height: 90vh;';
if (!empty($hero_bg)) {
    $hero_style .= " background-image: linear-gradient(rgba(255, 255, 255, 0.85), rgba(255, 255, 255, 0.85)), url('" . htmlspecialchars($hero_bg) . "'); background-size: cover; background-position: center;";
}
?>
<section id="home" class="section-padding d-flex align-items-center" style="<?php echo $hero_style; ?>">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 text-center text-lg-start" data-aos="fade-right">
                <span class="badge rounded-pill bg-primary-light text-primary px-3 py-2 mb-3 fw-bold"><i class="fas fa-graduation-cap me-1"></i><?php echo htmlspecialchars($profile['course']); ?></span>
                <h1 class="display-3 fw-bold mb-3" style="color: #1e293b;">
                    Hi, I'm <br><span class="text-primary"><?php echo htmlspecialchars($profile['name']); ?></span>
                </h1>
                <h3 class="fw-semibold text-secondary mb-3" style="font-size: 1.5rem;">
                    I am a <span id="typing-text" class="text-primary"></span><span class="typed-cursor">|</span>
                </h3>
                <p class="lead text-muted mb-4"><?php echo htmlspecialchars($profile['slogan']); ?></p>
                <div class="d-flex align-items-center mb-4 justify-content-center justify-content-lg-start text-muted small">
                    <span class="me-4"><i class="fas fa-map-marker-alt text-primary me-2"></i><?php echo htmlspecialchars($profile['location']); ?></span>
                    <span><i class="fas fa-university text-primary me-2"></i><?php echo htmlspecialchars($profile['institute']); ?></span>
                </div>
                <div class="d-flex gap-3 justify-content-center justify-content-lg-start flex-wrap">
                    <a href="#projects" class="btn btn-primary-custom px-4 py-3"><i class="fas fa-briefcase me-2"></i>View Projects</a>
                    <a href="#contact" class="btn btn-secondary-custom px-4 py-3"><i class="fas fa-envelope me-2"></i>Contact Me</a>
                </div>
            </div>
            <div class="col-lg-6 text-center animate-fade-in" data-aos="fade-left">
                <div class="profile-img-container mb-3">
                    <?php if (!empty($profile['profile_image'])): ?>
                        <img src="<?php echo htmlspecialchars($profile['profile_image']); ?>" class="profile-img-base <?php echo $shape_class; ?>" alt="Naitik S. Baldha">
                    <?php else: ?>
                        <!-- Standard placeholder image with professional style -->
                        <div class="profile-img-base <?php echo $shape_class; ?> d-flex align-items-center justify-content-center bg-light text-muted">
                            <i class="fas fa-user-tie fa-6x text-primary opacity-25"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($profile['resume_file'])): ?>
                    <div class="mt-3">
                        <a href="api/download.php?type=resume" class="btn btn-primary-custom px-4 py-2 rounded-pill"><i class="fas fa-file-download me-2"></i>Download Resume</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="section-padding bg-light">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle"><?php echo htmlspecialchars($settings['about_subtitle'] ?? 'Introduction'); ?></span>
            <h2 class="section-title mt-2"><?php echo htmlspecialchars($settings['about_heading'] ?? 'About Me'); ?></h2>
        </div>
        <div class="row justify-content-center" data-aos="fade-up" data-aos-delay="100">
            <div class="col-lg-9">
                <div class="glass-card p-5">
                    <div class="row g-4 align-items-center">
                        <div class="col-md-4 text-center border-end-md">
                            <div class="mb-3">
                                <i class="fas fa-graduation-cap fa-3x text-primary"></i>
                            </div>
                            <h5 class="fw-bold mb-1">Education Status</h5>
                            <p class="text-muted small m-0"><?php echo htmlspecialchars($profile['status']); ?></p>
                            <p class="text-primary small fw-semibold"><?php echo htmlspecialchars($profile['university']); ?></p>
                        </div>
                        <div class="col-md-8">
                            <h4 class="fw-bold mb-3">Professional Biography</h4>
                            <p class="text-muted mb-0" style="text-align: justify;"><?php echo nl2br(htmlspecialchars($bio)); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Skills Section -->
<section id="skills" class="section-padding bg-white">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Excellence</span>
            <h2 class="section-title mt-2">Technical Skills</h2>
        </div>
        
        <?php if (empty($skills)): ?>
            <div class="row" data-aos="fade-up">
                <div class="col-12 text-center py-5">
                    <div class="text-muted mb-3"><i class="fas fa-laptop-code fa-3x opacity-25"></i></div>
                    <p class="text-muted">No Skills Added Yet</p>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4" data-aos="fade-up">
                <?php foreach ($skills as $skill): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="glass-card p-4">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary-light text-primary rounded-3 p-2 me-3">
                                        <i class="<?php echo htmlspecialchars($skill['icon']); ?> fa-lg"></i>
                                    </div>
                                    <h5 class="fw-bold m-0" style="font-size: 1.1rem;"><?php echo htmlspecialchars($skill['name']); ?></h5>
                                </div>
                                <span class="fw-bold text-primary"><?php echo $skill['level']; ?>%</span>
                            </div>
                            <div class="progress" style="height: 6px; background-color: #e2e8f0; border-radius: 3px;">
                                <div class="progress-bar" role="progressbar" style="width: <?php echo $skill['level']; ?>%; background: var(--primary-gradient); border-radius: 3px;" aria-valuenow="<?php echo $skill['level']; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Interests / Resources Section -->
<section id="interests" class="section-padding bg-light">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Cyber Security & Data Science</span>
            <h2 class="section-title mt-2">Resources Library</h2>
        </div>

        <!-- Search Bar -->
        <div class="search-wrapper" data-aos="fade-up">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="resources-search" class="search-input" placeholder="Search books, notes, research papers...">
        </div>

        <!-- Dynamic Container -->
        <div class="row g-4" id="resources-container" data-aos="fade-up" data-aos-delay="100">
            <!-- Loaded via AJAX -->
        </div>

        <!-- Pagination -->
        <div id="resources-pagination" data-aos="fade-up">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</section>

<!-- Projects Section -->
<section id="projects" class="section-padding bg-white">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Innovations</span>
            <h2 class="section-title mt-2">Featured Projects</h2>
        </div>

        <!-- Search Bar -->
        <div class="search-wrapper" data-aos="fade-up">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="projects-search" class="search-input" placeholder="Search projects by name or technology...">
        </div>

        <!-- Dynamic Container -->
        <div class="row g-4" id="projects-container" data-aos="fade-up" data-aos-delay="100">
            <!-- Loaded via AJAX -->
        </div>

        <!-- Pagination -->
        <div id="projects-pagination" data-aos="fade-up">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</section>

<!-- Certificates Section -->
<section id="certificates" class="section-padding bg-light">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Qualifications</span>
            <h2 class="section-title mt-2">Certificates</h2>
        </div>

        <!-- Search Bar -->
        <div class="search-wrapper" data-aos="fade-up">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="certificates-search" class="search-input" placeholder="Search certificates...">
        </div>

        <!-- Dynamic Container -->
        <div class="row g-4" id="certificates-container" data-aos="fade-up" data-aos-delay="100">
            <!-- Loaded via AJAX -->
        </div>

        <!-- Pagination -->
        <div id="certificates-pagination" data-aos="fade-up">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</section>

<!-- Experience Section -->
<section id="experience" class="section-padding bg-white">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Timeline</span>
            <h2 class="section-title mt-2">Experience</h2>
        </div>
        
        <?php if (empty($experiences)): ?>
            <div class="row" data-aos="fade-up">
                <div class="col-12 text-center py-5">
                    <div class="text-muted mb-3"><i class="fas fa-history fa-3x opacity-25"></i></div>
                    <p class="text-muted">No Experience Added Yet</p>
                </div>
            </div>
        <?php else: ?>
            <div class="row justify-content-center" data-aos="fade-up">
                <div class="col-lg-9">
                    <div class="timeline-container">
                        <?php foreach ($experiences as $exp): ?>
                            <div class="timeline-item">
                                <div class="timeline-date"><?php echo htmlspecialchars($exp['duration']); ?></div>
                                <h4 class="timeline-title"><?php echo htmlspecialchars($exp['position']); ?></h4>
                                <h5 class="timeline-subtitle"><?php echo htmlspecialchars($exp['organization']); ?></h5>
                                <p class="text-muted m-0"><?php echo nl2br(htmlspecialchars($exp['description'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Education Section -->
<?php 
try {
    $education = $pdo->query("SELECT * FROM education ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {
    $education = [];
}
if (!empty($education)): ?>
<section id="education" class="section-padding bg-light border-top">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Academic Journey</span>
            <h2 class="section-title mt-2">Education</h2>
        </div>
        <div class="row justify-content-center" data-aos="fade-up">
            <div class="col-lg-9">
                <div class="timeline-container">
                    <?php foreach ($education as $edu): ?>
                        <div class="timeline-item">
                            <div class="timeline-date"><?php echo htmlspecialchars($edu['duration']); ?></div>
                            <h4 class="timeline-title"><?php echo htmlspecialchars($edu['degree']); ?></h4>
                            <h5 class="timeline-subtitle"><?php echo htmlspecialchars($edu['institution']); ?></h5>
                            <?php if (!empty($edu['score'])): ?>
                                <p class="text-muted m-0"><strong>Score:</strong> <?php echo htmlspecialchars($edu['score']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Online Platforms Section -->
<section id="platforms" class="section-padding bg-light">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Connect</span>
            <h2 class="section-title mt-2">Online Platforms</h2>
        </div>
        
        <?php if (empty($social_links)): ?>
            <div class="row" data-aos="fade-up">
                <div class="col-12 text-center py-5">
                    <div class="text-muted mb-3"><i class="fas fa-link fa-3x opacity-25"></i></div>
                    <p class="text-muted">No Platform Links Added Yet</p>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4 justify-content-center" data-aos="fade-up">
                <?php foreach ($social_links as $link): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="card glass-card platform-card text-decoration-none">
                            <div class="platform-icon">
                                <i class="<?php echo htmlspecialchars($link['icon']); ?>"></i>
                            </div>
                            <h5 class="fw-bold m-0" style="font-size: 1.05rem;"><?php echo htmlspecialchars($link['platform_name']); ?></h5>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Future Projects Roadmap Section -->
<section id="future-projects" class="section-padding bg-white">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Roadmap</span>
            <h2 class="section-title mt-2">Future Projects</h2>
        </div>
        
        <?php if (empty($future_projects)): ?>
            <div class="row" data-aos="fade-up">
                <div class="col-12 text-center py-5">
                    <div class="text-muted mb-3"><i class="fas fa-map-signs fa-3x opacity-25"></i></div>
                    <p class="text-muted">No Future Projects Added Yet</p>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4" data-aos="fade-up">
                <?php foreach ($future_projects as $proj): 
                    $status_badge = 'badge-planned';
                    $status_card = 'roadmap-status-planned';
                    if ($proj['status'] === 'Research') {
                        $status_badge = 'badge-research';
                        $status_card = 'roadmap-status-research';
                    } elseif ($proj['status'] === 'In Progress') {
                        $status_badge = 'badge-inprogress';
                        $status_card = 'roadmap-status-inprogress';
                    }
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="glass-card roadmap-card <?php echo $status_card; ?> p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge rounded-pill <?php echo $status_badge; ?> px-3 py-2 small fw-semibold"><?php echo htmlspecialchars($proj['status']); ?></span>
                                <span class="text-muted small"><i class="far fa-calendar-alt me-1"></i><?php echo date('Y-m-d', strtotime($proj['created_at'])); ?></span>
                            </div>
                            <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($proj['name']); ?></h5>
                            <p class="text-muted small mb-0 flex-grow-1"><?php echo nl2br(htmlspecialchars($proj['description'])); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Real-Time Statistics Section -->
<section class="section-padding bg-light border-top border-bottom">
    <div class="container text-center">
        <div class="row g-4">
            <div class="col-6 col-lg-2" data-aos="zoom-in" data-aos-delay="100">
                <div class="glass-card p-4">
                    <h2 class="display-5 fw-extrabold text-primary mb-1" id="stat-skills">0</h2>
                    <span class="small text-muted fw-bold text-uppercase">Total Skills</span>
                </div>
            </div>
            <div class="col-6 col-lg-2" data-aos="zoom-in" data-aos-delay="200">
                <div class="glass-card p-4">
                    <h2 class="display-5 fw-extrabold text-primary mb-1" id="stat-projects">0</h2>
                    <span class="small text-muted fw-bold text-uppercase">Total Projects</span>
                </div>
            </div>
            <div class="col-6 col-lg-2" data-aos="zoom-in" data-aos-delay="300">
                <div class="glass-card p-4">
                    <h2 class="display-5 fw-extrabold text-primary mb-1" id="stat-certificates">0</h2>
                    <span class="small text-muted fw-bold text-uppercase">Certificates</span>
                </div>
            </div>
            <div class="col-6 col-lg-2" data-aos="zoom-in" data-aos-delay="400">
                <div class="glass-card p-4">
                    <h2 class="display-5 fw-extrabold text-primary mb-1" id="stat-experiences">0</h2>
                    <span class="small text-muted fw-bold text-uppercase">Experiences</span>
                </div>
            </div>
            <div class="col-6 col-lg-2" data-aos="zoom-in" data-aos-delay="500">
                <div class="glass-card p-4">
                    <h2 class="display-5 fw-extrabold text-primary mb-1" id="stat-downloads">0</h2>
                    <span class="small text-muted fw-bold text-uppercase">Downloads</span>
                </div>
            </div>
            <div class="col-6 col-lg-2" data-aos="zoom-in" data-aos-delay="600">
                <div class="glass-card p-4">
                    <h2 class="display-5 fw-extrabold text-primary mb-1" id="stat-visitors">0</h2>
                    <span class="small text-muted fw-bold text-uppercase">Total Visitors</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Blogs Section -->
<?php if ($published_blogs_count > 0): ?>
<section id="blogs" class="section-padding bg-light border-bottom">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Articles & Updates</span>
            <h2 class="section-title mt-2">Latest Blogs</h2>
        </div>

        <!-- Search Bar -->
        <div class="search-wrapper" data-aos="fade-up">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="blogs-search" class="search-input" placeholder="Search articles by title or keyword...">
        </div>

        <!-- Dynamic Container -->
        <div class="row g-4" id="blogs-container" data-aos="fade-up" data-aos-delay="100">
            <!-- Loaded via AJAX -->
        </div>

        <!-- Pagination -->
        <div id="blogs-pagination" data-aos="fade-up">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Contact Section -->
<section id="contact" class="section-padding bg-white">
    <div class="container">
        <div class="section-title-wrapper text-center" data-aos="fade-up">
            <span class="section-subtitle">Reach Out</span>
            <h2 class="section-title mt-2">Contact Me</h2>
        </div>
        
        <div class="row justify-content-center" data-aos="fade-up" data-aos-delay="100">
            <div class="col-lg-8">
                <div class="glass-card p-5">
                    <form id="contact-form" novalidate>
                        <!-- Honeypot protection (Invisible field) -->
                        <div class="d-none">
                            <label>Do not fill this field if you are human:</label>
                            <input type="text" name="website" value="">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label text-muted small fw-bold">Your Name</label>
                                <input type="text" class="form-control rounded-3 py-3" name="name" required placeholder="e.g. John Doe">
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label text-muted small fw-bold">Your Email</label>
                                <input type="email" class="form-control rounded-3 py-3" name="email" required placeholder="e.g. john@example.com">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">Subject</label>
                            <input type="text" class="form-control rounded-3 py-3" name="subject" required placeholder="Subject of your message">
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">Message</label>
                            <textarea class="form-control rounded-3 py-3" name="message" rows="5" required placeholder="How can I help you?"></textarea>
                        </div>

                        <!-- Math Captcha -->
                        <div class="mb-4 d-flex align-items-center">
                            <div class="me-3 p-3 bg-light rounded-3 fw-bold border">
                                Solve: <span id="captcha-n1"><?php echo $n1; ?></span> + <span id="captcha-n2"><?php echo $n2; ?></span>
                            </div>
                            <div class="flex-grow-1">
                                <input type="number" class="form-control rounded-3 py-3" name="captcha" required placeholder="Enter answer">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-3 text-uppercase letter-spacing-1 fw-bold">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Blog Modal -->
<div class="modal fade" id="blogModal" tabindex="-1" aria-labelledby="blogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content glass-card border-0">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="blogModalLabel" style="color: #1e293b;"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
                <div id="blogModalImageContainer" class="mb-4 text-center d-none" style="max-height: 400px; overflow: hidden; border-radius: 12px;">
                    <img id="blogModalImage" src="" class="img-fluid w-100 h-100 object-fit-cover" alt="Blog Image">
                </div>
                <div class="d-flex align-items-center justify-content-between mb-3 text-muted small">
                    <span id="blogModalAuthor"><i class="fas fa-user-edit me-1"></i></span>
                    <span id="blogModalDate"><i class="far fa-calendar-alt me-1"></i></span>
                </div>
                <hr>
                <div id="blogModalContent" class="text-muted mt-3" style="text-align: justify; line-height: 1.6; white-space: pre-line;"></div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-secondary-custom px-4 py-2" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
// Include Footer
require_once 'includes/footer.php';
?>
