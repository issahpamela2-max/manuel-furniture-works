<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/SubscriberClass.php';
require_once __DIR__ . '/../core/email_layout.php';

class SubscriberController
{
    private $subscribers;

    public function __construct()
    {
        $this->subscribers = new SubscriberClass();
    }

    public function subscribe($email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '' || mb_strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Enter a valid email address.';
        }

        $existing = $this->subscribers->getByEmail($email);
        if ($existing && $existing['unsubscribed_at'] === null) {
            return 'already';
        }

        if (!$this->subscribers->subscribe($email)) {
            return 'We could not sign you up. Please try again.';
        }

        $row = $this->subscribers->getByEmail($email);
        if ($row) {
            hm_email_send($email, '', 'Welcome to the ' . HM_SITE_NAME . ' newsletter', [
                'label' => 'Newsletter',
                'title' => 'Thank you for signing up',
                'intro' => 'You will be the first to hear about new furniture, home décor and news from ' . HM_SITE_NAME . '. We only write when there is something worth sharing.',
                'notes' => ['Changed your mind? You can unsubscribe at any time with the link below.'],
                'button' => ['Unsubscribe', self::unsubscribeUrl($row['unsubscribe_token'])],
            ]);
        }
        return 'new';
    }

    public static function unsubscribeUrl($token)
    {
        return absolute_url(BASE_URL . 'views/unsubscribe.php?token=' . rawurlencode((string) $token));
    }

    public function unsubscribe($token)
    {
        return preg_match('/^[a-f0-9]{32}$/', (string) $token) ? $this->subscribers->unsubscribeByToken($token) : false;
    }

    public function getAll()
    {
        return $this->subscribers->getAll();
    }

    public function delete($subscriberId)
    {
        return $this->subscribers->delete((int) $subscriberId);
    }
}
