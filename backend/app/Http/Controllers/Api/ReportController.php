<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class ReportController extends Controller
{
    /**
     * Export orders to CSV
     */
    public function exportOrders(Request $request)
    {
        // Only managers (or super_admin) can export
        if ($request->user()->role !== 'manager' && $request->user()->role !== 'super_admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $washCenterId = $request->user()->wash_center_id;

        $orders = Order::with(['customer', 'vehicle', 'services'])
            ->when($washCenterId, function ($query, $washCenterId) {
                return $query->where('wash_center_id', $washCenterId);
            })
            ->get();

        $filename = "orders_report_" . date('Y-m-d') . ".csv";
        $handle = fopen('php://output', 'w');
        
        // Add BOM to fix UTF-8 in Excel
        fputs($handle, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));

        // Headers
        fputcsv($handle, ['رقم الطلب', 'اسم العميل', 'رقم الهاتف', 'رقم اللوحة', 'حالة الطلب', 'التكلفة الإجمالية', 'تاريخ الطلب']);

        foreach ($orders as $order) {
            fputcsv($handle, [
                $order->id,
                $order->customer ? $order->customer->name : 'N/A',
                $order->customer ? $order->customer->phone : 'N/A',
                $order->vehicle ? $order->vehicle->plate_number : 'N/A',
                $this->translateStatus($order->status),
                $order->total_cost,
                $order->created_at->format('Y-m-d H:i')
            ]);
        }

        fclose($handle);

        $headers = array(
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        );

        return Response::make('', 200, $headers);
    }

    private function translateStatus($status)
    {
        $statuses = [
            'pending' => 'قيد الانتظار',
            'in_progress' => 'جاري العمل',
            'completed' => 'مكتمل'
        ];
        return $statuses[$status] ?? $status;
    }
}
