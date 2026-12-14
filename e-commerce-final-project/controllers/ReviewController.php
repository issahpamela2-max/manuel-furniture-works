<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/ReviewClass.php';

class ReviewController
{
    private $reviews;

    public function __construct()
    {
        $this->reviews = new ReviewClass();
    }

    public function getForProduct($productId)
    {
        $productId = (int) $productId;
        $list = $this->reviews->getApproved($productId);
        $stars = $this->reviews->getStarCounts($productId);
        $count = array_sum($stars);
        $average = $count ? array_sum(array_map(function ($n, $star) { return $n * $star; }, $stars, array_keys($stars))) / $count : 0;

        return ['list' => $list, 'stars' => $stars, 'count' => $count, 'average' => round($average, 1)];
    }

    public function getSummaries(array $productIds)
    {
        return $this->reviews->getSummaries($productIds);
    }

    public function canReview($customerId, $productId)
    {
        return $customerId > 0 && $this->reviews->hasBought((int) $customerId, (int) $productId);
    }

    public function getOwn($customerId, $productId)
    {
        return $this->reviews->getOwn((int) $customerId, (int) $productId);
    }

    public function submit($customerId, $productId, array $in)
    {
        if (!$this->canReview($customerId, $productId)) {
            return ['message' => 'Only customers who have bought this piece can review it.', 'errors' => []];
        }

        $rating = (int) ($in['rating'] ?? 0);
        $title = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($in['title'] ?? ''))));
        $body = trim(strip_tags((string) ($in['body'] ?? '')));
        $errors = [];

        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Choose from 1 to 5 stars.';
        }
        if (mb_strlen($title) > 100) {
            $errors['title'] = 'Keep the headline to 100 characters.';
        }
        if (mb_strlen($body) < 10) {
            $errors['body'] = 'Tell other customers a little more (at least 10 characters).';
        } elseif (mb_strlen($body) > 2000) {
            $errors['body'] = 'Reviews can be up to 2,000 characters.';
        }

        if ($errors) {
            return ['message' => '', 'errors' => $errors];
        }

        return $this->reviews->save((int) $customerId, (int) $productId, $rating, $title, $body)
            ? true
            : ['message' => 'Your review could not be saved. Please try again.', 'errors' => []];
    }

    public function getRecentApproved($limit = 3)
    {
        return $this->reviews->getRecentApproved(max(1, (int) $limit));
    }

    public function getAll($status = '')
    {
        return $this->reviews->getAll(in_array($status, ['pending', 'approved', 'hidden'], true) ? $status : '');
    }

    public function countByStatus()
    {
        return $this->reviews->countByStatus();
    }

    public function get($reviewId)
    {
        return $this->reviews->get((int) $reviewId);
    }

    public function setStatus($reviewId, $status)
    {
        return in_array($status, ['approved', 'hidden', 'pending'], true)
            && $this->reviews->setStatus((int) $reviewId, $status);
    }

    public function reply($reviewId, $text)
    {
        $text = trim(strip_tags((string) $text));
        if (mb_strlen($text) > 500) {
            return 'Replies can be up to 500 characters.';
        }
        return $this->reviews->setReply((int) $reviewId, $text !== '' ? $text : null) ? true : 'The reply could not be saved.';
    }

    public function delete($reviewId)
    {
        return $this->reviews->delete((int) $reviewId);
    }
}
