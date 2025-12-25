<?php
/**
 * Thank You Page Template for DoContact
 */

if (!defined('ABSPATH')) exit;

// Get submission details if available
$submission_id = isset($_GET['submission_id']) ? intval($_GET['submission_id']) : 0;
$submission = null;
if ($submission_id) {
    $submission = DoContactDatabase::get_submission($submission_id);
}

$header = get_option('docontact_form_header', 'Thank You!');
$subheader = get_option('docontact_form_subheader', 'We have received your message and will get back to you shortly.');
$thankyou_title = get_option('docontact_thankyou_title', 'Thank You for Contacting Us!');
$thankyou_message = get_option('docontact_thankyou_message', 'Your message has been successfully submitted. We appreciate you reaching out and will respond to your inquiry as soon as possible.');
?>

<div class="docontact-thankyou-wrapper">
    <?php if (!empty($header)): ?>
        <div class="docontact-header" style="text-align: center; margin-bottom: 20px;">
            <h2><?php echo esc_html($header); ?></h2>
            <?php if (!empty($subheader)): ?>
                <p><?php echo esc_html($subheader); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="docontact-thankyou-content" style="text-align: center; padding: 20px; background: #f9f9f9; border-radius: 5px;">
        <h3><?php echo esc_html($thankyou_title); ?></h3>
        <p><?php echo esc_html($thankyou_message); ?></p>

        <?php if ($submission): ?>
            <div class="docontact-submission-summary" style="margin-top: 20px; text-align: left; max-width: 400px; margin-left: auto; margin-right: auto;">
                <h4>Submission Summary:</h4>
                <p><strong>Name:</strong> <?php echo esc_html($submission->first_name . ' ' . $submission->last_name); ?></p>
                <p><strong>Email:</strong> <?php echo esc_html($submission->email); ?></p>
                <p><strong>Phone:</strong> <?php echo esc_html($submission->phone); ?></p>
                <?php if (!empty($submission->service)): ?>
                    <p><strong>Service:</strong> <?php echo esc_html($submission->service); ?></p>
                <?php endif; ?>
                <p><strong>Submitted:</strong> <?php echo esc_html(date('F j, Y \a\t g:i A', strtotime($submission->submission_date))); ?></p>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px;">
            <a href="<?php echo esc_url(home_url()); ?>" class="docontact-button">Return to Home</a>
        </div>
    </div>
</div>