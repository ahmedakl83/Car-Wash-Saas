<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\Order;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Get vehicles associated with this customer
     */
    public function myVehicles(Request $request)
    {
        $customer = $request->user();
        
        // Ensure user is customer
        if ($customer->role !== 'customer') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $vehicles = $customer->vehicles()->get();

        return response()->json([
            'message' => 'تم جلب السيارات بنجاح',
            'vehicles' => $vehicles
        ]);
    }

    /**
     * Add a vehicle to this customer's profile
     */
    public function addVehicle(Request $request)
    {
        $request->validate([
            'plate_number' => 'required|string',
            'make' => 'nullable|string',
            'model' => 'nullable|string',
        ]);

        $customer = $request->user();

        if ($customer->role !== 'customer') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $vehicle = Vehicle::firstOrCreate(
            ['plate_number' => $request->plate_number],
            ['make' => $request->make, 'model' => $request->model]
        );

        // Link customer to vehicle without detaching others
        $vehicle->customers()->syncWithoutDetaching([
            $customer->id => ['updated_at' => now()]
        ]);

        return response()->json([
            'message' => 'تمت إضافة السيارة بنجاح',
            'vehicle' => $vehicle
        ]);
    }

    /**
     * Get orders associated with this customer
     */
    public function myOrders(Request $request)
    {
        $customer = $request->user();

        if ($customer->role !== 'customer') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $orders = $customer->orders()->with('services', 'vehicle', 'washCenter')->orderBy('created_at', 'desc')->get();

        return response()->json([
            'message' => 'تم جلب الطلبات بنجاح',
            'orders' => $orders
        ]);
    }

    /**
     * Rate a completed order
     */
    public function rateOrder(Request $request, $orderId)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string'
        ]);

        $customer = $request->user();
        $order = Order::findOrFail($orderId);

        if ($order->customer_id !== $customer->id) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        if ($order->status !== 'completed') {
            return response()->json(['message' => 'يمكنك تقييم الطلبات المكتملة فقط'], 400);
        }

        $order->update([
            'rating' => $request->rating,
            'review' => $request->review
        ]);

        return response()->json([
            'message' => 'تم إضافة التقييم بنجاح',
            'order' => $order
        ]);
    }
}
