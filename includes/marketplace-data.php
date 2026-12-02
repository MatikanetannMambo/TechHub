<?php
require_once __DIR__ . '/../public/products.php';

$availableBids = [
    ['id' => 'a', 'current' => 18900, 'closes' => 'in 2 days', 'bids' => 14],
    ['id' => 'laptop-a', 'current' => 55000, 'closes' => 'in 5 days', 'bids' => 22],
    ['id' => 'camera-b', 'current' => 42000, 'closes' => 'in 8 hours', 'bids' => 31],
    ['id' => 'camera-a', 'current' => 38000, 'closes' => 'in 1 day', 'bids' => 18],
    ['id' => 'tablet-a', 'current' => 24990, 'closes' => 'in 3 days', 'bids' => 9],
];

$myBids = [
    ['id' => 'f', 'myBid' => 15000, 'current' => 18900, 'closes' => 'in 2 days', 'status' => 'Active'],
    ['id' => 'camera-c', 'myBid' => 30000, 'current' => 32500, 'closes' => 'in 1 day', 'status' => 'Outbid'],
    ['id' => 'tablet-b', 'myBid' => 15590, 'status' => 'Closed'],
];

$availableTrades = [
    ['id' => 'tablet-c', 'lookingFor' => 'Smartphone or laptop', 'owner' => 'tech_trader01'],
    ['id' => 'camera-b', 'lookingFor' => 'Laptop or tablet', 'owner' => 'shutterbug_ph'],
    ['id' => 'laptop-c', 'lookingFor' => 'Gaming laptop + cash', 'owner' => 'workstation_king'],
];

$myTrades = [
    ['id' => 'f', 'offered' => 'iPhone 13', 'status' => 'Pending'],
    ['id' => 'camera-c', 'offered' => 'Sony Alpha a6400', 'status' => 'Accepted'],
    ['id' => 'tablet-b', 'offered' => 'Apple iPad (A16)', 'status' => 'Rejected'],
];

$sellerAuctions = [
    ['id' => 'a', 'startingBid' => 15000, 'highestBid' => 18900, 'closes' => 'in 2 days', 'status' => 'Active'],
    ['id' => 'laptop-a', 'startingBid' => 25000, 'highestBid' => 28500, 'closes' => 'in 5 days', 'status' => 'Active'],
    ['id' => 'camera-a', 'startingBid' => 28000, 'highestBid' => 32000, 'closes' => 'Closed', 'status' => 'Won'],
];

$sellerBidHistory = [
    'a' => [
        ['buyer' => 'Juan Dela Cruz', 'amount' => 18900, 'placed' => 'Today, 10:42 AM'],
        ['buyer' => 'Maria Santos', 'amount' => 18500, 'placed' => 'Today, 9:18 AM'],
        ['buyer' => 'Alex Reyes', 'amount' => 17200, 'placed' => 'Yesterday'],
    ],
    'laptop-a' => [
        ['buyer' => 'Maria Santos', 'amount' => 28500, 'placed' => 'Today, 11:15 AM'],
        ['buyer' => 'Juan Dela Cruz', 'amount' => 27000, 'placed' => 'Yesterday'],
    ],
    'camera-a' => [
        ['buyer' => 'Alex Reyes', 'amount' => 32000, 'placed' => 'Monday, 3:10 PM'],
    ],
];

$sellerTradeOffers = [
    ['id' => 'trade-001', 'yourProduct' => 'a', 'offeredProduct' => 'tablet-a', 'buyer' => 'Juan Dela Cruz', 'status' => 'Pending', 'message' => 'I can add the original charger to my offer.'],
    ['id' => 'trade-002', 'yourProduct' => 'laptop-a', 'offeredProduct' => 'camera-a', 'buyer' => 'Maria Santos', 'status' => 'Accepted', 'message' => 'The camera includes the kit lens and carrying case.'],
    ['id' => 'trade-003', 'yourProduct' => 'tablet-b', 'offeredProduct' => 'a', 'buyer' => 'Alex Reyes', 'status' => 'Rejected', 'message' => 'Interested in a direct item-for-item swap.'],
];
