<?php

namespace App\Security;

use App\Repository\UserRepository;
// ...

class CustomAuthenticator extends AbstractAuthenticator
{
    private $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function authenticate(Request $request): PassportInterface
    {
        // ...

//        return new Passport(
//            new UserBadge($email, function ($userIdentifier) {
//                return $this->userRepository->findOneBy(['email' => $userIdentifier]);
//            }),
//            $credentials
//        );
    }
}