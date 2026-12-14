<?php
// AI use: approach discussed with AI; implemented and modified by me.

require_once __DIR__ . '/../classes/CustomerClass.php';

class CustomerController
{
    private $customer;

    public function __construct()
    {
        $this->customer = new CustomerClass();
    }

    public function register($data)
    {
        if ($this->customer->emailExists($data['email'])) {
            return [
                'success' => false,
                'error' => 'We could not create an account with these details. If you already have an account, sign in or reset your password.',
            ];
        }

        $id = $this->customer->addCustomer(
            $data['name'],
            $data['email'],
            $data['pass'],
            $data['region'] ?? '',
            $data['city'] ?? '',
            $data['contact'] ?? '',
            $data['google_id'] ?? null
        );

        if (!$id) {
            return ['success' => false, 'error' => 'We could not create your account. Please try again.'];
        }

        return ['success' => true, 'customer' => $this->customer->getCustomerById($id)];
    }

    public function signInWithGoogle(array $profile)
    {
        $customer = $this->customer->getCustomerByGoogleId($profile['sub']);
        $isNew = false;

        if (!$customer) {
            $customer = $this->customer->getCustomerByEmail($profile['email']);
            if ($customer && ($customer['customer_status'] ?? 'active') === 'active' && (int) $customer['user_role'] !== 1) {
                $this->customer->linkGoogleId((int) $customer['customer_id'], $profile['sub']);
            }
        }

        if ($customer) {
            if (($customer['customer_status'] ?? 'active') !== 'active') {
                return ['error' => 'This account has been closed. Contact us if you would like to open it again.'];
            }
            if ((int) $customer['user_role'] === 1) {
                return ['error' => 'Staff accounts sign in with their email and password.'];
            }
            return ['customer' => $customer, 'new' => false];
        }

        $name = hm_check_name($profile['name']) === '' ? $profile['name'] : ucfirst(strtok($profile['email'], '@'));
        $name = hm_check_name($name) === '' ? $name : 'Customer';
        $id = $this->customer->addCustomer($name, $profile['email'], bin2hex(random_bytes(24)), '', '', '', $profile['sub']);
        if (!$id) {
            return ['error' => 'We could not create your account. Please try again.'];
        }
        $isNew = true;

        return ['customer' => $this->customer->getCustomerById($id), 'new' => $isNew];
    }

    public function login($email, $pass)
    {
        return $this->customer->login($email, $pass);
    }

    public function resetRecentlySent($customerId)
    {
        return $this->customer->resetSentWithin((int) $customerId, 120);
    }

    public function tooManyFailedLogins($email, $ip)
    {
        return $this->customer->tooManyFailedLogins($email, $ip);
    }

    public function recordFailedLogin($email, $ip)
    {
        $this->customer->recordFailedLogin($email, $ip);
    }

    public function clearFailedLogins($email)
    {
        $this->customer->clearFailedLogins($email);
    }

    public function getCustomer($customerId)
    {
        return $this->customer->getCustomerById($customerId);
    }

    public function getCustomerByEmail($email)
    {
        return $this->customer->getCustomerByEmail($email);
    }

    public function getAllCustomers()
    {
        return $this->customer->getAllCustomers();
    }

    public function getCustomerCount()
    {
        return $this->customer->getCustomerCount();
    }

    public function emailTaken($email, $exceptCustomerId)
    {
        return $this->customer->emailExists($email, $exceptCustomerId);
    }

    public function updateAccount($customerId, $data)
    {
        return $this->customer->updateCustomer(
            $customerId,
            $data['name'],
            $data['email'],
            $data['region'] ?? '',
            $data['city'] ?? '',
            $data['contact']
        );
    }

    public function passwordMatches($customerId, $password)
    {
        return $this->customer->passwordMatches($customerId, $password);
    }

    public function setPassword($customerId, $newPassword)
    {
        return $this->customer->setPassword($customerId, $newPassword);
    }

    public function createPasswordReset($customerId)
    {
        return $this->customer->createPasswordReset($customerId);
    }

    public function findPasswordReset($token)
    {
        return $this->customer->findPasswordReset($token);
    }

    public function usePasswordReset($resetId, $customerId, $newPassword)
    {
        return $this->customer->usePasswordReset($resetId, $customerId, $newPassword);
    }

    public function countOrdersInProgress($customerId)
    {
        return $this->customer->countOrdersInProgress($customerId);
    }

    public function closeAccount($customerId)
    {
        return $this->customer->closeAccount($customerId);
    }
}
