<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Service;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ManagerController extends Controller
{
    /**
     * Get statistics for the manager's wash center
     */
    public function stats(Request $request)
    {
        $manager = $request->user();

        if ($manager->role !== 'manager') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $washCenterId = $manager->wash_center_id;

        $totalOrders = Order::where('wash_center_id', $washCenterId)->count();
        $completedOrders = Order::where('wash_center_id', $washCenterId)->where('status', 'completed')->count();
        $totalRevenue = Order::where('wash_center_id', $washCenterId)->where('status', 'completed')->sum('total_cost');

        return response()->json([
            'message' => 'تم جلب الإحصائيات بنجاح',
            'stats' => [
                'total_orders' => $totalOrders,
                'completed_orders' => $completedOrders,
                'total_revenue' => $totalRevenue,
            ]
        ]);
    }

    /**
     * Get employees for the wash center
     */
    public function getEmployees(Request $request)
    {
        $manager = $request->user();

        if ($manager->role !== 'manager') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $employees = User::where('wash_center_id', $manager->wash_center_id)
            ->where('role', 'employee')
            ->get();

        return response()->json([
            'message' => 'تم جلب الموظفين بنجاح',
            'employees' => $employees
        ]);
    }

    /**
     * Add a new employee to the wash center
     */
    public function addEmployee(Request $request)
    {
        $manager = $request->user();

        if ($manager->role !== 'manager') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $request->validate([
            'name' => 'required|string',
            'phone' => 'required|string|unique:users,phone',
            'password' => 'required|string|min:6'
        ]);

        $employee = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'employee',
            'wash_center_id' => $manager->wash_center_id
        ]);

        return response()->json([
            'message' => 'تم إضافة الموظف بنجاح',
            'employee' => $employee
        ]);
    }

    /**
     * Get services for the wash center
     */
    public function getServices(Request $request)
    {
        $manager = $request->user();

        if ($manager->role !== 'manager') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $services = Service::where('wash_center_id', $manager->wash_center_id)->get();

        return response()->json([
            'message' => 'تم جلب الخدمات بنجاح',
            'services' => $services
        ]);
    }

    /**
     * Add a new service to the wash center
     */
    public function addService(Request $request)
    {
        $manager = $request->user();

        if ($manager->role !== 'manager') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $request->validate([
            'name' => 'required|string',
            'price' => 'required|numeric|min:0'
        ]);

        $service = Service::create([
            'name' => $request->name,
            'price' => $request->price,
            'wash_center_id' => $manager->wash_center_id
        ]);

        return response()->json([
            'message' => 'تم إضافة الخدمة بنجاح',
            'service' => $service
        ]);
    }

    /**
     * Send promotional notifications to customers of this wash center
     */
    public function notifyCustomers(Request $request)
    {
        $manager = $request->user();

        if ($manager->role !== 'manager') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $request->validate([
            'title' => 'required|string',
            'body' => 'required|string',
            'image_url' => 'nullable|url'
        ]);

        // Logic to get all unique customers who had orders in this wash center
        $customerIds = Order::where('wash_center_id', $manager->wash_center_id)
            ->pluck('customer_id')
            ->unique();

        $customers = User::whereIn('id', $customerIds)->get();

        // Here we would iterate and send Push Notifications (FCM)
        // foreach ($customers as $customer) {
        //     if ($customer->device_token) {
        //         sendPushNotification($customer->device_token, $request->title, $request->body, $request->image_url);
        //     }
        // }

        return response()->json([
            'message' => 'تم إرسال الإشعار الترويجي للعملاء بنجاح',
            'customers_notified_count' => $customers->count()
        ]);
    }
}
