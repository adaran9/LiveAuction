<?php

namespace App\Providers;

use App\Interfaces\AccountServiceInterface;
use App\Interfaces\AdminServiceInterface;
use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\BidServiceInterface;
use App\Interfaces\BillingServiceInterface;
use App\Interfaces\DisputeServiceInterface;
use App\Interfaces\FeeServiceInterface;
use App\Interfaces\ModerationServiceInterface;
use App\Interfaces\NotificationServiceInterface;
use App\Interfaces\OfferServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Interfaces\QuestionServiceInterface;
use App\Interfaces\ResultsServiceInterface;
use App\Interfaces\UserActivityServiceInterface;
use App\Interfaces\VerificationServiceInterface;
use App\Interfaces\VinServiceInterface;
use App\Interfaces\WatchlistServiceInterface;
use App\Services\AccountService;
use App\Services\AdminService;
use App\Services\AuctionService;
use App\Services\BidService;
use App\Services\BillingService;
use App\Services\DisputeService;
use App\Services\FeeService;
use App\Services\ModerationService;
use App\Services\NotificationService;
use App\Services\OfferService;
use App\Services\PaymentService;
use App\Services\QuestionService;
use App\Services\ResultsService;
use App\Services\UserActivityService;
use App\Services\VerificationService;
use App\Services\VinService;
use App\Services\WatchlistService;
use Illuminate\Support\ServiceProvider;

/**
 * The only place where service interfaces are bound to implementations.
 */
class ServicesServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        DisputeServiceInterface::class => DisputeService::class,
        VerificationServiceInterface::class => VerificationService::class,
        ModerationServiceInterface::class => ModerationService::class,
        AdminServiceInterface::class => AdminService::class,
        ResultsServiceInterface::class => ResultsService::class,
        QuestionServiceInterface::class => QuestionService::class,
        VinServiceInterface::class => VinService::class,
        OfferServiceInterface::class => OfferService::class,
        BillingServiceInterface::class => BillingService::class,
        FeeServiceInterface::class => FeeService::class,
        AuctionServiceInterface::class => AuctionService::class,
        AccountServiceInterface::class => AccountService::class,
        BidServiceInterface::class => BidService::class,
        WatchlistServiceInterface::class => WatchlistService::class,
        UserActivityServiceInterface::class => UserActivityService::class,
        NotificationServiceInterface::class => NotificationService::class,
        PaymentServiceInterface::class => PaymentService::class,
    ];
}
