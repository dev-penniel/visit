<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Enums\BookingStatus;
use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyType;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\Business;
use App\Models\PaymentProof;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomRate;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Remote demo photography used for properties and rooms.
     *
     * @var array<int, string>
     */
    private array $photos = [
        'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1445019980597-93fa8acb246c?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1618773928121-c32242e63f39?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1596394516093-501ba68a0ba6?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?auto=format&fit=crop&w=1400&q=80',
        'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?auto=format&fit=crop&w=1400&q=80',
    ];

    public function run(): void
    {
        $admin = User::factory()->platformAdmin()->create([
            'name' => 'Lynn Scott',
            'email' => 'lynn@visitsafrica.org.za',
            'phone' => '+27 11 555 0100',
        ]);

        // $owners = [
        //     'azure' => User::factory()->businessAdmin()->create([
        //         'name' => 'Thandi Mahlangu',
        //         'email' => 'owner@bookstay.test',
        //         'phone' => '+27 21 555 0142',
        //     ]),
        //     'acacia' => User::factory()->businessAdmin()->create([
        //         'name' => 'Amina Ochieng',
        //         'email' => 'owner.acacia@bookstay.test',
        //         'phone' => '+254 20 555 0188',
        //     ]),
        //     'umoya' => User::factory()->businessAdmin()->create([
        //         'name' => 'Sipho Ndlovu',
        //         'email' => 'owner.umoya@bookstay.test',
        //         'phone' => '+27 10 555 0177',
        //     ]),
        //     'pending' => User::factory()->businessAdmin()->create([
        //         'name' => 'Lena Brandt',
        //         'email' => 'owner.kalahari@bookstay.test',
        //         'phone' => '+264 61 555 0123',
        //     ]),
        // ];

        // $customers = collect([
        //     User::factory()->customer()->create([
        //         'name' => 'Jordan Daniels',
        //         'email' => 'customer@bookstay.test',
        //         'phone' => '+27 82 555 0199',
        //     ]),
        // ]);

        // $customerNames = [
        //     ['Zanele Dlamini', 'zanele.dlamini@example.com'],
        //     ['Kwame Mensah', 'kwame.mensah@example.com'],
        //     ['Aisha Patel', 'aisha.patel@example.com'],
        //     ['Liam O\'Connor', 'liam.oconnor@example.com'],
        //     ['Fatima Hassan', 'fatima.hassan@example.com'],
        //     ['Tendai Moyo', 'tendai.moyo@example.com'],
        //     ['Noah van Wyk', 'noah.vanwyk@example.com'],
        //     ['Chloe Dubois', 'chloe.dubois@example.com'],
        //     ['Ethan Naidoo', 'ethan.naidoo@example.com'],
        //     ['Grace Wanjiku', 'grace.wanjiku@example.com'],
        //     ['Michael Adeyemi', 'michael.adeyemi@example.com'],
        //     ['Sofia Almeida', 'sofia.almeida@example.com'],
        // ];

        // foreach ($customerNames as [$name, $email]) {
        //     $customers->push(User::factory()->customer()->create([
        //         'name' => $name,
        //         'email' => $email,
        //     ]));
        // }

        $this->seedSettings();

        $plans = $this->seedPlans();
        // $businesses = $this->seedBusinesses($owners, $plans);

        // $this->seedPropertiesAndRooms($businesses);
        // $this->seedBookings($businesses, $customers);
        // $this->seedSubscriptionPayments($businesses, $plans);
        // $this->seedActivity($admin, $businesses);
        // $this->seedNotifications($admin, $owners, $customers);
    }

    private function seedSettings(): void
    {
        $settings = [
            'currency' => 'USD',
            'bank_name' => 'First National Bank',
            'bank_account_name' => 'Visit',
            'bank_account_number' => '6201 4455 8890',
            'payment_instructions' => 'Transfer the exact booking total and use your booking reference as the payment reference. Upload proof of payment on the booking page so the property can verify your stay.',
            'support_email' => 'support@visitsafrica.org.ls',
            'support_phone' => '+27 11 555 0100',
        ];

        foreach ($settings as $key => $value) {
            PlatformSetting::set($key, $value);
        }
    }

    /**
     * @return array<string, SubscriptionPlan>
     */
    private function seedPlans(): array
    {
        return [
            'starter' => SubscriptionPlan::create([
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'For single properties getting their first bookings online.',
                'monthly_price' => 29,
                'annual_price' => 290,
                'property_limit' => 1,
                'room_limit' => 8,
                'staff_limit' => 2,
                'features' => [
                    'Unlimited bookings and guests',
                    'Manual bank transfer verification',
                    'Availability calendar',
                    'Booking and payment notifications',
                    'Standard email support',
                ],
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 1,
            ]),
            'growth' => SubscriptionPlan::create([
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'For growing portfolios that need more rooms and team seats.',
                'monthly_price' => 79,
                'annual_price' => 790,
                'property_limit' => 3,
                'room_limit' => 30,
                'staff_limit' => 8,
                'features' => [
                    'Everything in Starter',
                    'Seasonal and weekend rate plans',
                    'Maintenance blocks and holds',
                    'Revenue, occupancy and ADR reports',
                    'Priority email support',
                ],
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 2,
            ]),
            'scale' => SubscriptionPlan::create([
                'name' => 'Scale',
                'slug' => 'scale',
                'description' => 'Unlimited properties and rooms for established hospitality groups.',
                'monthly_price' => 199,
                'annual_price' => 1990,
                'property_limit' => null,
                'room_limit' => null,
                'staff_limit' => null,
                'features' => [
                    'Everything in Growth',
                    'Unlimited properties, rooms and staff',
                    'Multi-property reporting',
                    'Dedicated onboarding session',
                    'Priority platform support',
                ],
                'is_active' => true,
                'is_featured' => false,
                'sort_order' => 3,
            ]),
        ];
    }

    /**
     * @param  array<string, User>  $owners
     * @param  array<string, SubscriptionPlan>  $plans
     * @return array<string, Business>
     */
    private function seedBusinesses(array $owners, array $plans): array
    {
        $azure = Business::factory()->create([
            'owner_id' => $owners['azure']->id,
            'name' => 'Azure Sands Hospitality',
            'slug' => 'azure-sands',
            'type' => 'resort',
            'description' => 'A Cape Town hospitality group running a beachfront resort and a boutique city retreat.',
            'email' => 'stays@azuresands.test',
            'phone' => '+27 21 555 0142',
            'address' => '12 Beach Road, Camps Bay',
            'city' => 'Cape Town',
            'country' => 'South Africa',
            'website' => 'https://azuresands.test',
            'amenities' => ['Free WiFi', 'Breakfast', 'Swimming pool', 'Free parking', 'Restaurant', 'Bar', 'Spa', 'Airport shuttle'],
            'currency' => 'USD',
            'bank_name' => 'Standard Bank',
            'bank_account_name' => 'Azure Sands Hospitality',
            'bank_account_number' => '2081 4455 1100',
            'status' => BusinessStatus::Approved,
            'approved_at' => now()->subMonths(8),
            'approved_by' => $owners['azure']->id,
        ]);

        $acacia = Business::factory()->create([
            'owner_id' => $owners['acacia']->id,
            'name' => 'The Acacia Collection',
            'slug' => 'acacia-collection',
            'type' => 'lodge',
            'description' => 'Boutique lodges and tented camps across Nairobi and the Maasai Mara.',
            'email' => 'hello@acaciacollection.test',
            'phone' => '+254 20 555 0188',
            'address' => '48 Riverside Drive',
            'city' => 'Nairobi',
            'country' => 'Kenya',
            'website' => 'https://acaciacollection.test',
            'amenities' => ['Free WiFi', 'Breakfast', 'Restaurant', 'Airport shuttle', 'Spa', 'Pet friendly'],
            'currency' => 'USD',
            'bank_name' => 'Equity Bank',
            'bank_account_name' => 'The Acacia Collection',
            'bank_account_number' => '0170 2299 4411',
            'status' => BusinessStatus::Approved,
            'approved_at' => now()->subMonths(5),
            'approved_by' => $owners['acacia']->id,
        ]);

        $umoya = Business::factory()->create([
            'owner_id' => $owners['umoya']->id,
            'name' => 'Umoya Guesthouse',
            'slug' => 'umoya-guesthouse',
            'type' => 'guesthouse',
            'description' => 'A calm, art-filled guesthouse in the heart of Melville, Johannesburg.',
            'email' => 'stay@umoyaguesthouse.test',
            'phone' => '+27 10 555 0177',
            'address' => '7 4th Avenue, Melville',
            'city' => 'Johannesburg',
            'country' => 'South Africa',
            'website' => 'https://umoyaguesthouse.test',
            'amenities' => ['Free WiFi', 'Breakfast', 'Free parking', 'Laundry service'],
            'currency' => 'USD',
            'bank_name' => 'Absa',
            'bank_account_name' => 'Umoya Guesthouse',
            'bank_account_number' => '4055 7788 1200',
            'status' => BusinessStatus::Approved,
            'approved_at' => now()->subMonths(3),
            'approved_by' => $owners['umoya']->id,
        ]);

        $kalahari = Business::factory()->pending()->create([
            'owner_id' => $owners['pending']->id,
            'name' => 'Kalahari Lodge',
            'slug' => 'kalahari-lodge',
            'type' => 'lodge',
            'description' => 'A new eco-lodge on the edge of the Namib desert awaiting platform approval.',
            'email' => 'info@kalaharilodge.test',
            'phone' => '+264 61 555 0123',
            'address' => '5 Dune Ridge Road',
            'city' => 'Windhoek',
            'country' => 'Namibia',
            'currency' => 'USD',
            'status' => BusinessStatus::Pending,
        ]);

        $subscriptions = [
            [$azure, $plans['growth'], 79, now()->subMonths(8)],
            [$acacia, $plans['growth'], 79, now()->subMonths(5)],
            [$umoya, $plans['starter'], 29, now()->subMonths(3)],
        ];

        foreach ($subscriptions as [$business, $plan, $amount, $startedAt]) {
            Subscription::create([
                'business_id' => $business->id,
                'subscription_plan_id' => $plan->id,
                'billing_cycle' => BillingCycle::Monthly,
                'status' => SubscriptionStatus::Active,
                'amount' => $amount,
                'starts_at' => $startedAt,
                'ends_at' => now()->addMonths(3),
            ]);
        }

        Subscription::create([
            'business_id' => $kalahari->id,
            'subscription_plan_id' => $plans['starter']->id,
            'billing_cycle' => BillingCycle::Annual,
            'status' => SubscriptionStatus::Pending,
            'amount' => 290,
        ]);

        $businesses = compact('azure', 'acacia', 'umoya', 'kalahari');

        foreach ($businesses as $business) {
            if ($business->owner_id) {
                $business->users()->syncWithoutDetaching([
                    $business->owner_id => ['role' => 'owner'],
                ]);
            }
        }

        $manager = User::factory()->businessAdmin()->create([
            'name' => 'Precious Mabaso',
            'email' => 'manager@bookstay.test',
            'phone' => '+27 21 555 0155',
        ]);

        $azure->users()->syncWithoutDetaching([$manager->id => ['role' => 'manager']]);

        return $businesses;
    }

    /**
     * @param  array<string, Business>  $businesses
     */
    private function seedPropertiesAndRooms(array $businesses): void
    {
        $this->seedProperty($businesses['azure'], [
            'name' => 'Azure Sands Resort',
            'type' => PropertyType::Resort,
            'description' => 'A beachfront resort with direct access to Camps Bay beach, two pools and an ocean-facing restaurant. Every suite opens onto the Atlantic.',
            'address' => '12 Beach Road, Camps Bay',
            'city' => 'Cape Town',
            'country' => 'South Africa',
            'rating' => 4.8,
            'reviews_count' => 1284,
            'is_featured' => true,
            'images' => [$this->photos[0], $this->photos[1], $this->photos[2], $this->photos[8]],
            'rooms' => [
                ['Ocean View King', '101', 320, 2, 0, 1, [$this->photos[1], $this->photos[5]]],
                ['Ocean View Twin', '102', 340, 2, 1, 2, [$this->photos[3], $this->photos[6]]],
                ['Family Garden Suite', '103', 450, 2, 2, 2, [$this->photos[2], $this->photos[7]]],
                ['Poolside Deluxe', '104', 280, 2, 0, 1, [$this->photos[5], $this->photos[9]]],
                ['Presidential Suite', 'PH1', 890, 4, 2, 2, [$this->photos[7], $this->photos[10]]],
            ],
        ]);

        $this->seedProperty($businesses['azure'], [
            'name' => 'Azure Sands Boutique Suites',
            'type' => PropertyType::Guesthouse,
            'description' => 'A quiet, design-led retreat in the city bowl with a courtyard pool and mountain views.',
            'address' => '44 Kloof Street, Gardens',
            'city' => 'Cape Town',
            'country' => 'South Africa',
            'rating' => 4.6,
            'reviews_count' => 486,
            'images' => [$this->photos[11], $this->photos[3], $this->photos[6]],
            'rooms' => [
                ['Courtyard Queen', 'A1', 210, 2, 0, 1, [$this->photos[3]]],
                ['Loft Suite', 'A2', 275, 2, 1, 1, [$this->photos[6]]],
                ['Heritage Room', 'A3', 190, 2, 0, 1, [$this->photos[4]]],
            ],
        ]);

        $this->seedProperty($businesses['acacia'], [
            'name' => 'Acacia House Nairobi',
            'type' => PropertyType::Lodge,
            'description' => 'A garden lodge in leafy Riverside with a farm-to-table restaurant and a heated lap pool.',
            'address' => '48 Riverside Drive',
            'city' => 'Nairobi',
            'country' => 'Kenya',
            'rating' => 4.7,
            'reviews_count' => 742,
            'is_featured' => true,
            'images' => [$this->photos[4], $this->photos[9], $this->photos[2]],
            'rooms' => [
                ['Acacia Garden Room', 'G1', 180, 2, 0, 1, [$this->photos[3]]],
                ['Savannah Suite', 'G2', 260, 2, 1, 1, [$this->photos[7]]],
                ['Rooftop King', 'R1', 220, 2, 0, 1, [$this->photos[5]]],
                ['Family Cottage', 'C1', 310, 2, 2, 2, [$this->photos[2]]],
            ],
        ]);

        $this->seedProperty($businesses['acacia'], [
            'name' => 'Acacia Mara Tented Camp',
            'type' => PropertyType::Resort,
            'description' => 'Six luxury tents overlooking the Mara plains, with guided game drives and open-air dining.',
            'address' => 'Olare Motorogi Conservancy',
            'city' => 'Maasai Mara',
            'country' => 'Kenya',
            'rating' => 4.9,
            'reviews_count' => 318,
            'images' => [$this->photos[9], $this->photos[10], $this->photos[0]],
            'rooms' => [
                ['Tented Suite', 'T1', 520, 2, 0, 1, [$this->photos[10]]],
                ['Family Tent', 'T2', 640, 2, 2, 2, [$this->photos[9]]],
            ],
        ]);

        $this->seedProperty($businesses['umoya'], [
            'name' => 'Umoya Guesthouse Melville',
            'type' => PropertyType::Guesthouse,
            'description' => 'Seven individually decorated rooms in a restored Victorian house, two blocks from Melville\'s cafés and galleries.',
            'address' => '7 4th Avenue, Melville',
            'city' => 'Johannesburg',
            'country' => 'South Africa',
            'rating' => 4.5,
            'reviews_count' => 604,
            'images' => [$this->photos[11], $this->photos[4], $this->photos[3]],
            'rooms' => [
                ['Standard Double', '1', 95, 2, 0, 1, [$this->photos[4]]],
                ['Garden Cottage', '2', 140, 2, 1, 1, [$this->photos[11]]],
                ['Family Room', '3', 165, 2, 2, 2, [$this->photos[3]]],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedProperty(Business $business, array $data): void
    {
        $property = Property::create([
            'business_id' => $business->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'description' => $data['description'],
            'address' => $data['address'],
            'city' => $data['city'],
            'country' => $data['country'],
            'phone' => $business->phone,
            'email' => $business->email,
            'amenities' => $business->amenities,
            'images' => $data['images'],
            'house_rules' => 'No smoking indoors. Quiet hours after 22:00. Pets by arrangement.',
            'cancellation_policy' => 'Free cancellation up to 3 days before check-in. Later cancellations are charged one night.',
            'check_in_time' => '14:00',
            'check_out_time' => '10:00',
            'free_cancellation_days' => 3,
            'rating' => $data['rating'],
            'reviews_count' => $data['reviews_count'],
            'is_active' => true,
            'is_featured' => $data['is_featured'] ?? false,
        ]);

        foreach ($data['rooms'] as [$name, $number, $price, $adults, $children, $beds, $images]) {
            $room = Room::create([
                'business_id' => $business->id,
                'property_id' => $property->id,
                'name' => $name,
                'room_number' => $number,
                'description' => 'A comfortable '.$name.' with en-suite bathroom, air conditioning and complimentary WiFi.',
                'max_adults' => $adults,
                'max_children' => $children,
                'beds' => $beds,
                'price_per_night' => $price,
                'images' => $images,
                'facilities' => ['Air conditioning', 'Private bathroom', 'Free WiFi', 'Flat-screen TV', 'Coffee machine'],
                'is_active' => true,
            ]);

            RoomRate::create([
                'room_id' => $room->id,
                'name' => 'Peak season',
                'starts_on' => now()->addMonths(2)->startOfMonth()->toDateString(),
                'ends_on' => now()->addMonths(3)->startOfMonth()->subDay()->toDateString(),
                'price_per_night' => (int) round($price * 1.25),
                'min_nights' => 2,
            ]);
        }
    }

    /**
     * @param  array<string, Business>  $businesses
     * @param  Collection<int, User>  $customers
     */
    private function seedBookings(array $businesses, $customers): void
    {
        $approved = [$businesses['azure'], $businesses['acacia'], $businesses['umoya']];
        $today = now()->startOfDay();

        foreach ($approved as $business) {
            $rooms = Room::query()->where('business_id', $business->id)->get();

            foreach ($rooms as $room) {
                $cursor = $today->copy()->subDays(fake()->numberBetween(70, 100))->startOfDay();

                while ($cursor->lt($today->copy()->addDays(80))) {
                    $nights = fake()->numberBetween(1, 5);
                    $checkIn = $cursor->copy();
                    $checkOut = $checkIn->copy()->addDays($nights);

                    if ($checkOut->lt($today)) {
                        $status = fake()->boolean(18) ? BookingStatus::Cancelled : BookingStatus::Completed;
                    } elseif ($checkIn->lte($today) && $checkOut->gt($today)) {
                        $status = BookingStatus::CheckedIn;
                    } elseif (fake()->boolean(70)) {
                        $status = BookingStatus::Confirmed;
                    } elseif (fake()->boolean(60)) {
                        $status = BookingStatus::AwaitingVerification;
                    } else {
                        $status = BookingStatus::PendingPayment;
                    }

                    $customer = $customers->random();
                    $nightly = $room->priceForDate($checkIn);
                    $subtotal = $nightly * $nights;

                    $booking = Booking::create([
                        'business_id' => $business->id,
                        'property_id' => $room->property_id,
                        'room_id' => $room->id,
                        'customer_id' => $customer->id,
                        'guest_name' => $customer->name,
                        'guest_email' => $customer->email,
                        'guest_phone' => $customer->phone ?: fake()->phoneNumber(),
                        'adults' => min($room->max_adults, fake()->numberBetween(1, 2)),
                        'children' => min($room->max_children, fake()->numberBetween(0, 1)),
                        'check_in' => $checkIn->toDateString(),
                        'check_out' => $checkOut->toDateString(),
                        'nights' => $nights,
                        'nightly_rate' => $nightly,
                        'subtotal' => $subtotal,
                        'total' => $subtotal,
                        'status' => $status,
                        'special_requests' => fake()->boolean(25) ? fake()->sentence() : null,
                        'hold_expires_at' => match ($status) {
                            BookingStatus::PendingPayment => now()->addMinutes(45),
                            BookingStatus::AwaitingVerification => now()->addHours(20),
                            default => null,
                        },
                        'confirmed_at' => in_array($status, [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed], true)
                            ? $checkIn->copy()->subDays(2)
                            : null,
                        'cancelled_at' => $status === BookingStatus::Cancelled ? $checkIn->copy()->subDays(3) : null,
                        'cancellation_reason' => $status === BookingStatus::Cancelled ? 'Guest changed travel plans.' : null,
                    ]);

                    if (in_array($status, [BookingStatus::AwaitingVerification, BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed], true)) {
                        $this->attachProof($booking, $status);
                    }

                    $cursor = $checkOut->copy()->addDays(fake()->numberBetween(4, 16));
                }
            }
        }
    }

    private function attachProof(Booking $booking, BookingStatus $status): void
    {
        if ($status === BookingStatus::AwaitingVerification) {
            $proofStatus = PaymentStatus::Pending;
        } elseif ($status === BookingStatus::Confirmed && fake()->boolean(35)) {
            return;
        } else {
            $proofStatus = PaymentStatus::Approved;
        }

        $path = 'payment-proofs/'.$booking->business_id.'/'.$booking->reference.'.pdf';
        Storage::disk('local')->put($path, $this->fakePdf('Proof of payment for '.$booking->reference));

        PaymentProof::create([
            'booking_id' => $booking->id,
            'business_id' => $booking->business_id,
            'uploaded_by' => $booking->customer_id,
            'path' => $path,
            'original_name' => 'proof-'.$booking->reference.'.pdf',
            'mime_type' => 'application/pdf',
            'size' => 48120,
            'amount' => $booking->total,
            'reference' => 'TRX-'.Str::upper(Str::random(8)),
            'status' => $proofStatus,
            'reviewed_at' => $proofStatus === PaymentStatus::Approved ? $booking->confirmed_at ?? now() : null,
            'reviewed_by' => $proofStatus === PaymentStatus::Approved
                ? Business::query()->find($booking->business_id)?->owner_id
                : null,
        ]);
    }

    /**
     * @param  array<string, Business>  $businesses
     * @param  array<string, SubscriptionPlan>  $plans
     */
    private function seedSubscriptionPayments(array $businesses, array $plans): void
    {
        foreach (['azure', 'acacia', 'umoya'] as $key) {
            $business = $businesses[$key];
            $subscription = $business->subscriptions()->latest()->first();
            $path = 'subscription-proofs/'.$business->id.'/'.$subscription->id.'.pdf';

            Storage::disk('local')->put($path, $this->fakePdf('Subscription payment for '.$business->name));

            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'business_id' => $business->id,
                'reference' => SubscriptionPayment::generateReference(),
                'amount' => $subscription->amount,
                'method' => 'bank_transfer',
                'proof_path' => $path,
                'original_name' => 'subscription-'.$business->slug.'.pdf',
                'mime_type' => 'application/pdf',
                'size' => 52100,
                'status' => PaymentStatus::Approved,
                'reviewed_by' => User::query()->where('role', 'platform_admin')->value('id'),
                'reviewed_at' => $subscription->starts_at,
            ]);
        }

        $umoya = $businesses['umoya'];
        $subscription = $umoya->subscriptions()->latest()->first();
        $path = 'subscription-proofs/'.$umoya->id.'/renewal.pdf';

        Storage::disk('local')->put($path, $this->fakePdf('Renewal payment for '.$umoya->name));

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'business_id' => $umoya->id,
            'reference' => SubscriptionPayment::generateReference(),
            'amount' => $subscription->amount,
            'method' => 'bank_transfer',
            'proof_path' => $path,
            'original_name' => 'umoya-renewal.pdf',
            'mime_type' => 'application/pdf',
            'size' => 51200,
            'status' => PaymentStatus::Pending,
        ]);

        $kalahari = $businesses['kalahari'];
        $pendingSubscription = $kalahari->subscriptions()->latest()->first();
        $path = 'subscription-proofs/'.$kalahari->id.'/activation.pdf';

        Storage::disk('local')->put($path, $this->fakePdf('Activation payment for '.$kalahari->name));

        SubscriptionPayment::create([
            'subscription_id' => $pendingSubscription->id,
            'business_id' => $kalahari->id,
            'reference' => SubscriptionPayment::generateReference(),
            'amount' => $pendingSubscription->amount,
            'method' => 'bank_transfer',
            'proof_path' => $path,
            'original_name' => 'kalahari-activation.pdf',
            'mime_type' => 'application/pdf',
            'size' => 50900,
            'status' => PaymentStatus::Pending,
        ]);
    }

    /**
     * @param  array<string, Business>  $businesses
     */
    private function seedActivity(User $admin, array $businesses): void
    {
        $entries = [
            ['subscription.approved', 'Subscription payment approved for The Acacia Collection', $businesses['acacia'], now()->subDays(12)],
            ['business.approved', 'Business Umoya Guesthouse approved', $businesses['umoya'], now()->subDays(9)],
            ['payment.approved', 'Payment approved for booking BK-SEEDED01', $businesses['azure'], now()->subDays(6)],
            ['business.submitted', 'Business Kalahari Lodge submitted for review', $businesses['kalahari'], now()->subDays(4)],
            ['plan.updated', 'Subscription plan Growth updated', null, now()->subDays(2)],
            ['settings.updated', 'Platform settings updated by '.$admin->name, null, now()->subDay()],
        ];

        foreach ($entries as [$action, $description, $business, $createdAt]) {
            DB::table('activity_logs')->insert([
                'user_id' => $admin->id,
                'business_id' => $business?->id,
                'action' => $action,
                'description' => $description,
                'subject_type' => null,
                'subject_id' => null,
                'properties' => json_encode([]),
                'ip_address' => '127.0.0.1',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    /**
     * @param  array<string, User>  $owners
     * @param  Collection<int, User>  $customers
     */
    private function seedNotifications(User $admin, array $owners, $customers): void
    {
        $rows = [
            [$admin, 'New business application', 'Kalahari Lodge has applied to join the marketplace and is awaiting your review.', route('admin.businesses.index'), 'building', 'warning', now()->subHours(4), null],
            [$admin, 'Subscription payment pending', 'Umoya Guesthouse submitted proof for a Starter plan renewal.', route('admin.subscription-payments.index'), 'credit-card', 'info', now()->subHours(6), null],
            [$admin, 'Platform settings saved', 'Payment account details were updated successfully.', route('admin.settings.edit'), 'cog', 'success', now()->subDay(), now()->subHours(20)],
            [$owners['azure'], 'New booking received', 'A guest reserved the Presidential Suite for 3 nights.', route('partner.bookings.index'), 'calendar', 'success', now()->subHours(2), null],
            [$owners['azure'], 'Proof of payment uploaded', 'A guest uploaded proof of payment for a confirmed stay.', route('partner.payments.index'), 'receipt', 'info', now()->subHours(5), null],
            [$customers->first(), 'Welcome to BookStay', 'Your account is ready. Start exploring stays across Africa.', route('search'), 'sparkles', 'success', now()->subDays(3), now()->subDays(2)],
        ];

        foreach ($rows as [$user, $title, $message, $url, $icon, $tone, $createdAt, $readAt]) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\DemoNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode([
                    'title' => $title,
                    'message' => $message,
                    'url' => $url,
                    'icon' => $icon,
                    'tone' => $tone,
                ]),
                'read_at' => $readAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    private function fakePdf(string $title): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [] /Count 0 >>\nendobj\n% {$title}\n%%EOF\n";
    }
}
