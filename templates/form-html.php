<div class="docontact-form-wrapper">

    <?php
    $header = get_option('docontact_form_header', '');
    $subheader = get_option('docontact_form_subheader', '');
    ?>
    <?php if (!empty($header)): ?>
        <div class="docontact-header" style="text-align: center; margin-bottom: 20px;">
            <h2><?php echo esc_html($header); ?></h2>
            <?php if (!empty($subheader)): ?>
                <p><?php echo esc_html($subheader); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form id="docontact-form" class="docontact-form" method="POST">
        <div class="docontact-form-group">
            <label for="first_name">First Name <span class="required">*</span></label>
            <input type="text" id="first_name" name="first_name" class="docontact-input" required>
            <span class="error-message" id="error-first_name"></span>
        </div>

        <div class="docontact-form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" class="docontact-input">
            <span class="error-message" id="error-last_name"></span>
        </div>

        <div class="docontact-form-group">
            <label for="email">Email <span class="required">*</span></label>
            <input type="email" id="email" name="email" class="docontact-input" required>
            <span class="error-message" id="error-email"></span>
        </div>

        <div class="docontact-form-group">
            <label for="phone">Phone Number <span class="required">*</span></label>
            <input type="tel" id="phone" name="phone" class="docontact-input" required>
            <span class="error-message" id="error-phone"></span>
        </div>

        <div class="docontact-form-group">
            <label for="service">Service Required</label>
            <select id="service" name="service" class="docontact-input">
                <option value="">Select a service</option>
                <?php
                $services = get_option('docontact_services', []);
                $services = is_array($services) ? array_filter($services, 'strlen') : [];

                // Only output options when services are configured
                if (! empty($services)) {
                    foreach ($services as $service) {
                        echo '<option value="' . esc_attr($service) . '">' . esc_html($service) . '</option>';
                    }
                }
                ?>
            </select>
            <span class="error-message" id="error-service"></span>
        </div>

        <div class="docontact-form-group">
            <label for="message">Message</label>
            <textarea id="message" name="message" class="docontact-input docontact-textarea" rows="5" maxlength="600" placeholder="Enter Your Message"></textarea>
            <div class="docontact-meta">
                <small class="char-counter">Characters: <span id="message-count">0</span>/600</small>
            </div>
            <span class="error-message" id="error-message"></span>
        </div>

        <div class="docontact-form-group">
            <button type="submit" id="submit-btn" class="docontact-button">Submit</button>
            <div id="docontact-loading" class="docontact-loading" style="display:none;">
                <span class="spinner"></span>
                <span>Processing...</span>
            </div>
        </div>
    </form>

    <div id="docontact-message" class="docontact-message" style="display:none;"></div>

</div>
