<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    /**
     * Search for a vehicle by plate number and retrieve associated customers.
     * The most recent customer to interact with the vehicle appears first.
     */
    public function searchVehicle(Request $request)
    {
        $request->validate(['plate_number' => 'required|string']);

        $vehicle = Vehicle::where('plate_number', $request->plate_number)->first();

        if (!$vehicle) {
            return response()->json([
                'message' => 'السيارة غير مسجلة من قبل',
                'vehicle' => null,
                'customers' => []
            ]);
        }

        // Get customers associated with this vehicle, ordered by the pivot table's updated_at (most recent first)
        $customers = $vehicle->customers()
            ->orderByPivot('updated_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'تم العثور على السيارة',
            'vehicle' => $vehicle,
            'customers' => $customers
        ]);
    }

    /**
     * Create a new wash order
     */
    public function createOrder(Request $request)
    {
        $request->validate([
            'plate_number' => 'required|string',
            'customer_phone' => 'required|string',
            'service_ids' => 'required|array',
            'service_ids.*' => 'exists:services,id',
            'notes' => 'nullable|string',
            'photos_before' => 'nullable|array',
        ]);

        $employee = $request->user();

        // 1. Find or create the vehicle
        $vehicle = Vehicle::firstOrCreate(['plate_number' => $request->plate_number]);

        // 2. Find or create the customer
        $customer = User::firstOrCreate(
            ['phone' => $request->customer_phone],
            ['name' => 'عميل ' . $request->customer_phone, 'role' => 'customer', 'password' => bcrypt('123456')]
        );

        // 3. Link customer to vehicle (update timestamp if exists to make it most recent)
        $vehicle->customers()->syncWithoutDetaching([
            $customer->id => ['updated_at' => now()]
        ]);

        // 4. Calculate total cost based on selected services
        $services = \App\Models\Service::whereIn('id', $request->service_ids)->get();
        $totalCost = $services->sum('price');

        // 5. Create Order
        $order = Order::create([
            'wash_center_id' => $employee->wash_center_id,
            'employee_id' => $employee->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => 'pending',
            'total_cost' => $totalCost,
            'notes' => $request->notes,
            'photos_before' => $request->photos_before ? json_encode($request->photos_before) : null,
        ]);

        // 6. Attach services to order with their current prices
        foreach ($services as $service) {
            $order->services()->attach($service->id, ['price_at_time' => $service->price]);
        }

        return response()->json([
            'message' => 'تم إنشاء الطلب بنجاح',
            'order' => $order->load('services', 'vehicle', 'customer')
        ]);
    }

    /**
     * Update order status (e.g. from pending -> in_progress -> completed)
     */
    public function updateOrderStatus(Request $request, $orderId)
    {
        $request->validate([
            'status' => 'required|in:pending,in_progress,completed',
            'photos_after' => 'nullable|array',
        ]);

        $order = Order::findOrFail($orderId);

        // Ensure the employee belongs to the same wash center
        if ($order->wash_center_id !== $request->user()->wash_center_id) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $order->status = $request->status;
        
        if ($request->has('photos_after')) {
            $order->photos_after = json_encode($request->photos_after);
        }

        $order->save();

        // If completed, trigger notifications
        if ($order->status === 'completed') {
            $this->notifyCustomer($order);
        }

        return response()->json([
            'message' => 'تم تحديث حالة الطلب بنجاح',
            'order' => $order
        ]);
    }

    /**
     * Notification Logic (Push vs WhatsApp fallback)
     */
    private function notifyCustomer(Order $order)
    {
        $customer = User::find($order->customer_id);

        if ($customer && $customer->fcm_token) {
            // Note: In production, use kreait/laravel-firebase or another FCM package to send actual notifications.
            \Illuminate\Support\Facades\Log::info("Sending FCM Push to customer {$customer->id} with token {$customer->fcm_token}: Your car is ready. Total cost: {$order->total_cost}");
        } else {
            // Fallback to SMS or WhatsApp if no token
            \Illuminate\Support\Facades\Log::info("Sending SMS/WhatsApp to customer {$customer->id} at {$customer->phone}: Your car is ready. Total cost: {$order->total_cost}");
        }
    }
}
