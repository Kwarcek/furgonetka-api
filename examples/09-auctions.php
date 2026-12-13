<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Kwarcek\FurgonetkaApi\Enum\AuctionOfferDecision;
use Kwarcek\FurgonetkaApi\Enum\AuctionOpinionType;
use Kwarcek\FurgonetkaApi\Exception\ApiException;

try {
    $client = exampleClient();
    $auctions = $client->auctions();

    $companies = $client->account()->getCompanies()->toArray();
    $companyList = $companies['companies'] ?? (array_is_list($companies) ? $companies : []);
    $firstCompany = $companyList[0] ?? null;
    $companyId = is_array($firstCompany) && isset($firstCompany['id']) && is_int($firstCompany['id'])
        ? $firstCompany['id']
        : null;

    if ($companyId !== null) {
        exampleSay('getUserOpinions(order): HTTP ' . $auctions->getUserOpinions($companyId, 5, AuctionOpinionType::Order)->statusCode);
        exampleSay('getUserOpinions(transport): HTTP ' . $auctions->getUserOpinions($companyId, 5, AuctionOpinionType::Transport)->statusCode);
    } else {
        exampleSay('getUserOpinions skipped (no company on account)');
    }

    $packagesId = (int) (exampleEnv('EXAMPLE_AUCTION_PACKAGES_ID') ?? 0);
    $roomId = (int) (exampleEnv('EXAMPLE_AUCTION_ROOM_ID') ?? 0);
    $offerId = (int) (exampleEnv('EXAMPLE_OFFER_ID') ?? 0);

    $auctionCalls = [
        'getAuctionDetails' => static fn () => $auctions->getAuctionDetails($packagesId),
        'getDiscussion' => static fn () => $auctions->getDiscussion($packagesId, $roomId),
        'addDiscussionEntry' => static fn () => $auctions->addDiscussionEntry($packagesId, $roomId, ['message' => 'Hello from the example']),
        'extendAuction' => static fn () => $auctions->extendAuction($packagesId),
        'decideOffer' => static fn () => $auctions->decideOffer($offerId, ['decision' => AuctionOfferDecision::Accept]),
        'rateCompany' => static fn () => $auctions->rateCompany($packagesId, ['rate' => 'positive']),
    ];
    foreach ($auctionCalls as $label => $call) {
        try {
            $response = $call();
            exampleSay($label . ': HTTP ' . $response->statusCode);
        } catch (ApiException $e) {
            exampleSay($label . ': HTTP ' . $e->statusCode . ' (set EXAMPLE_AUCTION_* ids from a real Sandbox auction)');
        }
    }

    exampleSay('09-auctions.php finished');
} catch (Throwable $e) {
    exampleFailed($e);
}
