<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class LoadBalancerController extends Controller
{
    private $nodes = [
        'http://127.0.0.1:8001',
        'http://127.0.0.1:8002'
    ];

    public function handleRequest(Request $request)
    {
        $index = Cache::get('lb_index', 0);
        $targetNode = $this->nodes[$index];

        $nextIndex = ($index + 1) % count($this->nodes);
        Cache::put('lb_index', $nextIndex);

        $method = $request->method();     
        $path = $request->path();          
        $data = $request->all();           
        $headers = $request->headers->all();

        try {
            $response = Http::withHeaders($headers)
                            ->send($method, "{$targetNode}/{$path}", [
                                'json' => $data
                            ]);

            return response($response->body(), $response->status())
                ->header('X-LoadBalancer-Directed-To', $targetNode)
                ->header('Content-Type', 'application/json');

        } catch (\Exception $e) {
            return response()->json([
                'load_balancer_status' => 'Failed',
                'error' => 'Node unreachable',
                'target_node' => $targetNode
            ], 502);
        }
    }
}