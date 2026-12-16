<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomRental\PayRoomContractRequest;
use App\Http\Requests\RoomRental\RespondRoomApplicationRequest;
use App\Http\Requests\RoomRental\StoreRoomApplicationRequest;
use App\Http\Requests\RoomRental\StoreRoomListingRequest;
use App\Services\RoomRentalService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomRentalController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RoomRentalService $roomRentalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rooms = $this->roomRentalService->browseRooms(
            $request->only([
                'city_id',
                'area_id',
                'room_type',
                'gender_preference',
                'max_rent',
                'smoking_allowed',
                'pets_allowed',
                'utilities_included',
            ]),
            (int) $request->integer('per_page', 15)
        );

        return $this->paginated($rooms, 'تم جلب الغرف المتاحة بنجاح.');
    }

    public function show(int $id): JsonResponse
    {
        $room = $this->roomRentalService->showRoom($id);

        return $this->success($room, 'تم جلب تفاصيل الغرفة بنجاح.');
    }

    public function store(StoreRoomListingRequest $request): JsonResponse
    {
        $room = $this->roomRentalService->publishRoom(
            (int) $request->user()->id,
            $request->validated()
        );

        return $this->created($room, 'تم نشر تفاصيل الغرفة بنجاح.');
    }

    public function apply(StoreRoomApplicationRequest $request, int $id): JsonResponse
    {
        $application = $this->roomRentalService->apply(
            (int) $request->user()->id,
            $id,
            $request->validated()
        );

        return $this->created($application, 'تم إرسال طلب استئجار الغرفة بنجاح.');
    }

    public function myApplications(Request $request): JsonResponse
    {
        $applications = $this->roomRentalService->myApplications(
            (int) $request->user()->id,
            (int) $request->integer('per_page', 15)
        );

        return response()->json([
            'status' => true,
            'data' => $applications->items(),
            'payment_channels' => $this->roomRentalService->getManualPaymentChannels(),
            'meta' => [
                'current_page' => $applications->currentPage(),
                'per_page' => $applications->perPage(),
                'total' => $applications->total(),
                'last_page' => $applications->lastPage(),
            ],
            'links' => [
                'first' => $applications->url(1),
                'last' => $applications->url($applications->lastPage()),
                'prev' => $applications->previousPageUrl(),
                'next' => $applications->nextPageUrl(),
            ],
        ]);
    }

    public function hostApplications(Request $request): JsonResponse
    {
        $applications = $this->roomRentalService->hostApplications(
            (int) $request->user()->id,
            $request->filled('room_listing_id') ? (int) $request->integer('room_listing_id') : null,
            (int) $request->integer('per_page', 15)
        );

        return $this->paginated($applications, 'تم جلب طلبات المستأجرين للغرف بنجاح.');
    }

    public function accept(RespondRoomApplicationRequest $request, int $id): JsonResponse
    {
        $result = $this->roomRentalService->acceptApplication(
            (int) $request->user()->id,
            $id,
            $request->validated('host_notes')
        );

        $message = ($result['contract'] ?? null) !== null
            ? 'تم قبول الطلب وإصدار عقد الإيجار وجدول الدفعات.'
            : 'تم قبول الطلب بنجاح ويمكنك الآن التواصل مع المستأجر لتحديد المعاينة.';

        return $this->success($result, $message);
    }

    public function reject(RespondRoomApplicationRequest $request, int $id): JsonResponse
    {
        $application = $this->roomRentalService->rejectApplication(
            (int) $request->user()->id,
            $id,
            $request->validated('host_notes')
        );

        return $this->success($application, 'تم رفض الطلب.');
    }

    public function pay(PayRoomContractRequest $request, int $paymentId): JsonResponse
    {
        $result = $this->roomRentalService->initiatePaymentCheckout(
            (int) $request->user()->id,
            $paymentId,
            $request->validated('method'),
            [
                'reference' => $request->validated('reference'),
                'proof_image' => $request->file('proof_image'),
                'notes' => $request->validated('notes'),
            ]
        );

        return $this->success($result, 'تم إنشاء طلب الدفع بنجاح.');
    }
}
