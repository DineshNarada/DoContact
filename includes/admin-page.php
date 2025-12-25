<?php

if (!defined('ABSPATH')) exit;

/**
 * DoContact Admin Dashboard Class
 */
class DoContactAdmin {

    /**
     * Constructor - Register admin hooks
     */
    public function __construct() {
        add_action('admin_menu', [$this, 'register_menu']);
    }

    /**
     * Register admin menu
     */
    public function register_menu() {
        add_menu_page(
            'DoContact Submissions',
            'DoContact',
            'manage_options',
            'docontact-submissions',
            [$this, 'render_dashboard'],
            'dashicons-email',
            25
        );

        add_submenu_page(
            'docontact-submissions',
            'DoContact Settings',
            'Settings',
            'manage_options',
            'docontact-settings',
            [$this, 'render_settings']
        );
    }

    /**
     * Render admin dashboard
     */
    public function render_dashboard() {
        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized access');
        }

        // Prepare deletion flag for transient popup
        $docontact_deleted = false;
        $docontact_deleted_count = 0;

        // Handle bulk delete POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['docontact_dashboard_nonce'])) {
            if (!wp_verify_nonce($_POST['docontact_dashboard_nonce'], 'docontact_dashboard_action')) {
                wp_die('Security check failed');
            }

            if (isset($_POST['action']) && $_POST['action'] === 'bulk_delete' && !empty($_POST['docontact_selected'])) {
                $ids = array_map('intval', (array) $_POST['docontact_selected']);
                foreach ($ids as $id) {
                    DoContactDatabase::delete_submission($id);
                }
                $docontact_deleted = true;
                $docontact_deleted_count = count($ids);
            }
        }

        // Get search parameters
        $search_email = isset($_GET['search_email']) ? sanitize_text_field($_GET['search_email']) : '';
        $search_phone = isset($_GET['search_phone']) ? sanitize_text_field($_GET['search_phone']) : '';

        // Get pagination
        $items_per_page = 10;
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;

        // Get total count first (with search filters)
        $total_count = DoContactDatabase::get_total_count($search_email, $search_phone);
        $total_pages = ceil($total_count / $items_per_page);

        // Adjust current page if it exceeds total pages
        $current_page = max(1, min($current_page, $total_pages));
        $offset = ($current_page - 1) * $items_per_page;

        // Get submissions (with search filters)
        $submissions = DoContactDatabase::get_submissions($items_per_page, $offset, $search_email, $search_phone);

        ?>
        <div class="wrap">
            <h1>DoContact Form Submissions</h1>
            <p>Total submissions: <strong><?php echo esc_html($total_count); ?></strong></p>

            <!-- Search Form -->
            <div class="docontact-search-form" style="background:#fff; padding:15px; border:1px solid #ccc; border-radius:5px; margin-bottom:20px;">
                <h3>Search Submissions</h3>
                <form method="get" action="">
                    <input type="hidden" name="page" value="docontact-submissions">
                    <table class="form-table" style="margin:0;">
                        <tr>
                            <th><label for="search_email">Email:</label></th>
                            <td><input type="text" id="search_email" name="search_email" value="<?php echo esc_attr($search_email); ?>" class="regular-text" placeholder="Search by email..."></td>
                        </tr>
                        <tr>
                            <th><label for="search_phone">Phone:</label></th>
                            <td><input type="text" id="search_phone" name="search_phone" value="<?php echo esc_attr($search_phone); ?>" class="regular-text" placeholder="Search by phone..."></td>
                        </tr>
                    </table>
                    <p class="submit" style="margin:10px 0 0 0;">
                        <button type="submit" class="button button-primary">Search</button>
                        <?php if (!empty($search_email) || !empty($search_phone)): ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=docontact-submissions')); ?>" class="button">Clear Search</a>
                        <?php endif; ?>
                    </p>
                </form>
            </div>

            <?php if (!empty($docontact_deleted)): ?>
                <div id="docontact_delete_popup" style="display:none; position:fixed; top:20px; right:20px; background:#f44336; color:#fff; font-weight:800; padding:10px 14px; border-radius:4px; box-shadow:0 2px 8px rgba(0,0,0,0.15); z-index:5000;">
                    Deleted...!
                </div>
                <script>
                (function(){
                    var p = document.getElementById('docontact_delete_popup');
                    if (!p) return;
                    p.style.display = 'block';
                    setTimeout(function(){
                        p.style.display = 'none';
                    }, 3000);
                })();
                </script>
            <?php endif; ?>

            <?php if (empty($submissions)): ?>
                <p>No submissions yet.</p>
            <?php else: ?>
                <form method="post" id="docontact_bulk_form">
                    <?php wp_nonce_field('docontact_dashboard_action', 'docontact_dashboard_nonce'); ?>
                    <input type="hidden" name="action" value="bulk_delete">
                    <?php if ($total_pages > 1): ?>
                        <div class="tablenav top" style="text-align: right; margin-bottom: 10px;">
                            <div class="tablenav-pages">
                                <span class="displaying-num"><?php echo esc_html(sprintf('%d of %d', $current_page, $total_pages)); ?></span>
                                <span class="pagination-links">
                                    <?php
                                    $pagination_args = [
                                        'base' => add_query_arg('paged', '%#%'),
                                        'format' => '',
                                        'prev_text' => 'Previous',
                                        'next_text' => 'Next',
                                        'total' => $total_pages,
                                        'current' => $current_page,
                                        'mid_size' => 0,
                                        'type' => 'array'
                                    ];

                                    // Preserve search parameters in pagination
                                    if (!empty($search_email)) {
                                        $pagination_args['add_args']['search_email'] = $search_email;
                                    }
                                    if (!empty($search_phone)) {
                                        $pagination_args['add_args']['search_phone'] = $search_phone;
                                    }

                                    echo join("\n", paginate_links($pagination_args));
                                    ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                    <table class="widefat striped">
                            <thead>
                        <tr>
                            <th>ID</th>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Required Service/s</th>
                            <th>Submitted Date</th>
                            <th>Message</th>
                            <th>Select <input type="checkbox" id="docontact_select_all" aria-label="Select all submissions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $submission): ?>
                            <tr>
                                <td><?php echo esc_html($submission->id); ?></td>
                                <td><?php echo esc_html($submission->first_name); ?></td>
                                <td><?php echo esc_html($submission->last_name); ?></td>
                                <td><a href="mailto:<?php echo esc_attr($submission->email); ?>"><?php echo esc_html($submission->email); ?></a></td>
                                <td><?php echo esc_html($submission->phone); ?></td>
                                <td><?php echo esc_html($submission->service); ?></td>
                                <td>
                                    <?php
                                    $ts = strtotime($submission->submission_date);
                                    if ($ts !== false) {
                                        echo esc_html(date('Y-m-d H:i', $ts)); // Removing the seconds for cleaner display
                                    } else {
                                        echo esc_html($submission->submission_date);
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $msg = wp_strip_all_tags( $submission->message );
                                    $max_chars = 20;
                                    $needs_trunc = ( mb_strlen( $msg ) > $max_chars );
                                    $truncated = $needs_trunc ? mb_substr( $msg, 0, $max_chars ) . '.....' : $msg;
                                    ?>
                                    <div class="docontact-message-cell" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:320px; display:inline-block; vertical-align:middle;">
                                        <span class="docontact-message-preview"><?php echo esc_html( $truncated ); ?></span>
                                        <?php if ( $needs_trunc ): ?>
                                            <button type="button" class="button-link docontact-view-text" style="vertical-align:middle; padding:0; margin:0; border:0; background:none; color:#0073aa; cursor:pointer;" data-full="<?php echo esc_attr( $msg ); ?>">View Text</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <input type="checkbox" class="docontact-select-checkbox" name="docontact_selected[]" value="<?php echo esc_attr( $submission->id ); ?>" aria-label="<?php echo esc_attr( 'Select submission ' . $submission->id ); ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    </table>

                    <div style="text-align:right; margin-top:10px;">
                        <button type="button" id="docontact_bulk_delete_btn" class="button button-primary">Delete</button>
                    </div>

                    <div id="docontact_modal" style="display:none; position:fixed;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;">
                        <div style="background:#fff;max-width:420px;margin:120px auto;padding:20px;border-radius:6px;box-shadow:0 2px 10px rgba(0,0,0,0.2);">
                            <p style="margin-bottom:18px;">Are you sure you want to delete the selected submissions?</p>
                            <div style="text-align:right;">
                                <button type="button" id="docontact_cancel_delete" class="button">Cancel</button>
                                <button type="button" id="docontact_confirm_delete" class="button button-primary" style="margin-left:8px;">Delete</button>
                            </div>
                        </div>
                    </div>

                    <style>
                        .docontact-message-popup { font-size:13px; line-height:1.4; border-radius:4px; max-width:420px; word-wrap:break-word; }
                        .docontact-view-text:focus { outline: none; box-shadow: 0 0 0 2px rgba(0,115,170,0.15); }
                    </style>
                    <script>
                    (function(){
                        var selectAll = document.getElementById('docontact_select_all');
                        if (selectAll) {
                            selectAll.addEventListener('change', function(){
                                var checkboxes = document.querySelectorAll('.docontact-select-checkbox');
                                checkboxes.forEach(function(cb){ cb.checked = selectAll.checked; });
                            });
                        }

                        var deleteBtn = document.getElementById('docontact_bulk_delete_btn');
                        var modal = document.getElementById('docontact_modal');
                        var cancelBtn = document.getElementById('docontact_cancel_delete');
                        var confirmBtn = document.getElementById('docontact_confirm_delete');
                        var form = document.getElementById('docontact_bulk_form');

                        function anyChecked(){
                            var cbs = document.querySelectorAll('.docontact-select-checkbox');
                            return Array.prototype.slice.call(cbs).some(function(cb){ return cb.checked; });
                        }

                        if (deleteBtn) {
                            deleteBtn.addEventListener('click', function(){
                                if (!anyChecked()) {
                                    alert('Please select at least one submission to delete.');
                                    return;
                                }
                                modal.style.display = 'block';
                            });
                        }

                        if (cancelBtn) {
                            cancelBtn.addEventListener('click', function(){ modal.style.display = 'none'; });
                        }

                        if (confirmBtn && form) {
                            confirmBtn.addEventListener('click', function(){
                                form.submit();
                            });
                        }

                        // Message popup logic
                        var popup = null;
                        function createPopup(){
                            if (popup) return popup;
                            popup = document.createElement('div');
                            popup.className = 'docontact-message-popup';
                            popup.style.position = 'absolute';
                            popup.style.zIndex = 10000;
                            popup.style.background = '#fff';
                            popup.style.border = '1px solid #dcdcdc';
                            popup.style.padding = '10px';
                            popup.style.boxShadow = '0 2px 8px rgba(0,0,0,0.12)';
                            popup.style.display = 'none';
                            document.body.appendChild(popup);

                            // Close when clicking outside
                            document.addEventListener('click', function(e){
                                if (!popup) return;
                                if (e.target.closest('.docontact-view-text')) return;
                                if (!popup.contains(e.target)) popup.style.display = 'none';
                            });

                            return popup;
                        }

                        // Wire up view buttons
                        function attachViewButtons(){
                            var buttons = document.querySelectorAll('.docontact-view-text');
                            if (!buttons || !buttons.length) return;
                            buttons.forEach(function(btn){
                                btn.addEventListener('click', function(e){
                                    e.stopPropagation();
                                    var full = btn.getAttribute('data-full') || '';
                                    var p = createPopup();
                                    // set text while preserving newlines
                                    p.textContent = full;
                                    p.style.display = 'block';
                                    // position next to button
                                    var rect = btn.getBoundingClientRect();
                                    // temporarily make visible to measure
                                    p.style.left = '0px'; p.style.top = '0px';
                                    var pw = p.offsetWidth;
                                    var ph = p.offsetHeight;
                                    var left = rect.right + window.pageXOffset + 8;
                                    var top = rect.top + window.pageYOffset - 6;
                                    // if overflowing to right, place to left
                                    var viewportRight = window.pageXOffset + document.documentElement.clientWidth;
                                    if (left + pw > viewportRight) {
                                        left = rect.left + window.pageXOffset - pw - 8;
                                    }
                                    // ensure not off top
                                    if (top < window.pageYOffset + 8) top = window.pageYOffset + 8;
                                    p.style.left = left + 'px';
                                    p.style.top = top + 'px';
                                });
                            });
                        }

                        attachViewButtons();

                        // If rows are updated dynamically later, re-attach as needed
                        // (not required for the current static rendering)

                    })();
                    </script>

                </form>
            <?php endif; ?>
        </div>

        <?php
        
    }
    
    /**
     * Render settings page
     */
    public function render_settings() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized access');
        }

        // Get current tab
        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'services';

        // Handle form submission
        if (isset($_POST['docontact_settings_nonce'])) {
            if (!wp_verify_nonce($_POST['docontact_settings_nonce'], 'docontact_settings_action')) {
                wp_die('Security check failed');
            }

            if (isset($_POST['action'])) {
                $action = sanitize_text_field($_POST['action']);

                if ($action === 'add_service') {
                    $service_name = sanitize_text_field($_POST['service_name']);
                    if (!empty($service_name)) {
                        $services = $this->get_services();
                        $services[] = $service_name;
                        update_option('docontact_services', $services);
                        echo '<div class="notice notice-success"><p>Service added successfully!</p></div>';
                    }
                } elseif ($action === 'delete_service') {
                    $index = intval($_POST['service_index']);
                    $services = $this->get_services();
                    unset($services[$index]);
                    $services = array_values($services); // Re-index array
                    update_option('docontact_services', $services);
                    echo '<div class="notice notice-success"><p>Service deleted successfully!</p></div>';
                } elseif ($action === 'edit_service') {
                    $index = intval($_POST['service_index']);
                    $service_name = sanitize_text_field($_POST['service_name']);
                    if (!empty($service_name)) {
                        $services = $this->get_services();
                        if (isset($services[$index])) {
                            $services[$index] = $service_name;
                            update_option('docontact_services', $services);
                            echo '<div class="notice notice-success"><p>Service updated successfully!</p></div>';
                        }
                    }
                } elseif ($action === 'update_header_subheader') {
                    $header = sanitize_text_field($_POST['form_header']);
                    $subheader = sanitize_text_field($_POST['form_subheader']);
                    update_option('docontact_form_header', $header);
                    update_option('docontact_form_subheader', $subheader);
                    echo '<div class="notice notice-success"><p>Header and subheader updated successfully!</p></div>';
                } elseif ($action === 'update_thankyou') {
                    $thankyou_title = sanitize_text_field($_POST['thankyou_title']);
                    $thankyou_message = sanitize_textarea_field($_POST['thankyou_message']);
                    update_option('docontact_thankyou_title', $thankyou_title);
                    update_option('docontact_thankyou_message', $thankyou_message);
                    echo '<div class="notice notice-success"><p>Thank you page updated successfully!</p></div>';
                }
            }
        }

        $services = $this->get_services();

        ?>
        <div class="wrap">
            <h1>DoContact Settings</h1>

            <nav class="nav-tab-wrapper">
                <a href="?page=docontact-settings&tab=services" class="nav-tab <?php echo $current_tab == 'services' ? 'nav-tab-active' : ''; ?>">Services</a>
                <a href="?page=docontact-settings&tab=form" class="nav-tab <?php echo $current_tab == 'form' ? 'nav-tab-active' : ''; ?>">Form Customization</a>
                <a href="?page=docontact-settings&tab=thankyou" class="nav-tab <?php echo $current_tab == 'thankyou' ? 'nav-tab-active' : ''; ?>">Thank You Page</a>
                <a href="?page=docontact-settings&tab=instructions" class="nav-tab <?php echo $current_tab == 'instructions' ? 'nav-tab-active' : ''; ?>">Instructions</a>
            </nav>

            <div class="docontact-settings-container">
                <?php if ($current_tab == 'services'): ?>
                <div class="docontact-settings-section">
                    <h2>Manage Services</h2>
                    <p>Add or remove services that appear in the contact form dropdown.</p>

                    <h3>Current Services</h3>
                    <?php if (empty($services)): ?>
                        <p><em>No services configured yet.</em></p>
                    <?php else: ?>
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th>Service Name</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($services as $index => $service): ?>
                                    <tr>
                                        <td class="service-name-cell" data-original="<?php echo esc_attr($service); ?>"><?php echo esc_html($service); ?></td>
                                        <td>
                                            <button type="button" class="edit-service-btn button" data-index="<?php echo $index; ?>">Edit</button>
                                            <form method="post" style="display:inline;">
                                                <?php wp_nonce_field('docontact_settings_action', 'docontact_settings_nonce'); ?>
                                                <input type="hidden" name="action" value="delete_service">
                                                <input type="hidden" name="service_index" value="<?php echo esc_attr($index); ?>">
                                                <button type="submit" class="button button-link-delete" onclick="return confirm('Are you sure?')">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <h3>Add New Service</h3>
                    <form method="post">
                        <?php wp_nonce_field('docontact_settings_action', 'docontact_settings_nonce'); ?>
                        <input type="hidden" name="action" value="add_service">
                        <table class="form-table">
                            <tr>
                                <th><label for="service_name">Service Name</label></th>
                                <td>
                                    <input type="text" id="service_name" name="service_name" class="regular-text" placeholder="e.g., Web Development" required>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <button type="submit" class="button button-primary">Add Service</button>
                        </p>
                    </form>
                </div>
                <?php elseif ($current_tab == 'form'): ?>
                <div class="docontact-settings-section">
                    <h2>Header and Subheader Customization</h2>
                    <p>Customize the header and subheader displayed at the top of the contact form.</p>

                    <form method="post">
                        <?php wp_nonce_field('docontact_settings_action', 'docontact_settings_nonce'); ?>
                        <input type="hidden" name="action" value="update_header_subheader">
                        <table class="form-table">
                            <tr>
                                <th><label for="form_header">Header</label></th>
                                <td><input type="text" id="form_header" name="form_header" class="regular-text" value="<?php echo esc_attr(get_option('docontact_form_header', '')); ?>" placeholder="e.g., Contact Us"></td>
                            </tr>
                            <tr>
                                <th><label for="form_subheader">Subheader</label></th>
                                <td><input type="text" id="form_subheader" name="form_subheader" class="regular-text" value="<?php echo esc_attr(get_option('docontact_form_subheader', '')); ?>" placeholder="e.g., We'd love to hear from you"></td>
                            </tr>
                        </table>
                        <p class="submit">
                            <button type="submit" class="button button-primary">Save Changes</button>
                        </p>
                    </form>
                </div>
                <?php elseif ($current_tab == 'thankyou'): ?>
                <div class="docontact-settings-section">
                    <h2>Thank You Page Customization</h2>
                    <p>Customize the title and message displayed on the thank you page after successful form submission.</p>

                    <form method="post">
                        <?php wp_nonce_field('docontact_settings_action', 'docontact_settings_nonce'); ?>
                        <input type="hidden" name="action" value="update_thankyou">
                        <table class="form-table">
                            <tr>
                                <th><label for="thankyou_title">Thank You Title</label></th>
                                <td><input type="text" id="thankyou_title" name="thankyou_title" class="regular-text" value="<?php echo esc_attr(get_option('docontact_thankyou_title', 'Thank You for Contacting Us!')); ?>" placeholder="e.g., Thank You for Contacting Us!"></td>
                            </tr>
                            <tr>
                                <th><label for="thankyou_message">Thank You Message</label></th>
                                <td><textarea id="thankyou_message" name="thankyou_message" class="large-text" rows="3" placeholder="e.g., Your message has been successfully submitted. We appreciate you reaching out and will respond to your inquiry as soon as possible."><?php echo esc_textarea(get_option('docontact_thankyou_message', 'Your message has been successfully submitted. We appreciate you reaching out and will respond to your inquiry as soon as possible.')); ?></textarea></td>
                            </tr>
                        </table>
                        <p class="submit">
                            <button type="submit" class="button button-primary">Save Changes</button>
                        </p>
                    </form>
                </div>
                <?php elseif ($current_tab == 'instructions'): ?>
                <div class="docontact-settings-section">
                    <h2>Plugin Instructions</h2>
                    <div style="background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 5px;">
                        <h3>How to Use DoContact Plugin</h3>
                        <ol>
                            <li><strong>Activate the Plugin:</strong> Go to WordPress Admin → Plugins → Activate "DoContact Form".</li>
                            <li><strong>Add the Form to a Page/Post:</strong> Use the shortcode <button type="button" class="button" onclick="copyShortcode('docontact_form_shortcode')">[docontact_form]</button> in any page or post content where you want the contact form to appear.</li>
                            <li><strong>Access Submissions:</strong> Go to WordPress Admin → DoContact → View and manage all form submissions.</li>
                            <li><strong>Configure Services:</strong> In the Services tab, add the services you offer that will appear in the form's dropdown menu.</li>
                            <li><strong>Customize Form:</strong> Use the Form Customization tab to set custom header and subheader text.</li>
                            <li><strong>Customize Thank You Page:</strong> Use the Thank You Page tab to personalize the message users see after submitting the form.</li>
                        </ol>

                        <h3>Shortcodes</h3>
                        <ul>
                            <li><code id="docontact_form_shortcode">[docontact_form]</code> - Displays the contact form</li>
                            <li><code>[docontact_thankyou]</code> - The form handler automatically redirects to displays the thank you page</li>
                        </ul>

                        <h3>Features</h3>
                        <ul>
                            <li>AJAX-powered form submission for better user experience</li>
                            <li>Admin dashboard to view and manage submissions</li>
                            <li>Search and filter submissions by email or phone</li>
                            <li>Bulk delete functionality</li>
                            <li>Customizable services dropdown</li>
                            <li>Customizable form headers and thank you messages</li>
                            <li>Responsive design</li>
                        </ul>

                        <h3>Troubleshooting</h3>
                        <ul>
                            <li>Ensure the plugin is activated</li>
                            <li>Check that the shortcode is correctly placed in the page/post content</li>
                            <li>Verify that your theme supports shortcodes</li>
                            <li>Check browser console for JavaScript errors if AJAX submission fails</li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        <style>
            .docontact-settings-container {
                max-width: 800px;
                margin: 20px 0;
            }
            .docontact-settings-section {
                background: #fff;
                padding: 20px;
                border: 1px solid #ccc;
                border-radius: 5px;
            }
            .nav-tab-wrapper {
                margin-bottom: 20px;
            }
        </style>

        <script>
        function copyShortcode(id) {
            var codeElement = document.getElementById(id);
            if (codeElement) {
                var text = codeElement.textContent || codeElement.innerText;
                navigator.clipboard.writeText(text).then(function() {
                    alert('Shortcode copied to clipboard!');
                }).catch(function(err) {
                    console.error('Failed to copy: ', err);
                });
            }
        }

        document.addEventListener('click', function(e){
            if (e.target.classList.contains('edit-service-btn')) {
                var index = e.target.getAttribute('data-index');
                var td = e.target.closest('tr').querySelector('.service-name-cell');
                var original = td.getAttribute('data-original');
                var nonceValue = document.querySelector('[name="docontact_settings_nonce"]').value;
                var formHTML = '<form method="post" style="display:inline;">' +
                    '<input type="hidden" name="docontact_settings_nonce" value="' + nonceValue + '">' +
                    '<input type="hidden" name="action" value="edit_service">' +
                    '<input type="hidden" name="service_index" value="' + index + '">' +
                    '<input type="text" name="service_name" value="' + original.replace(/'/g, '&#39;') + '">' +
                    '<button type="submit" class="button button-primary">Save</button>' +
                    '<button type="button" class="cancel-edit button">Cancel</button>' +
                    '</form>';
                td.innerHTML = formHTML;
                e.target.style.display = 'none';
            } else if (e.target.classList.contains('cancel-edit')) {
                var tr = e.target.closest('tr');
                var td = tr.querySelector('.service-name-cell');
                var original = td.getAttribute('data-original');
                td.innerHTML = original;
                tr.querySelector('.edit-service-btn').style.display = 'inline-block';
            }
        });
        </script>

        <?php
    }

    /**
     * Get all services
     */
    private function get_services() {
        $services = get_option('docontact_services', []);
        // Ensure we return a clean array of non-empty service names, or an empty array
        $services = is_array($services) ? array_filter($services, 'strlen') : [];

        return $services;
    }
}

