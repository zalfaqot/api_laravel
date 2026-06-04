<?php

namespace App\Http\Controllers;

// use App\Models\Product;
use App\Jobs\CacheProductPageJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;


class ProductController extends Controller
{
    use ApiResponser;
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function index(Request $request){

        

        $page = $request->get('page', 1);
        $cacheKey = "products:list:page:$page";

        //\Log::info('DISPATCH JOB PAGE: '.$page);
        app('queue')->push(new CacheProductPageJob($page));

        // cek cache dulu
        $products = Cache::get($cacheKey);

        if (!$products) {

            if (!Cache::get("products:loading:$page")) {
                Cache::put("products:loading:$page", true, 3000);
                dispatch(new CacheProductPageJob($page));
            }

            return $this->successResponse([
                'message' => 'Data sedang disiapkan',
                'page' => $page
            ]);
        }

        return $this->successResponse($products);

    }

    public function show($product){}

    public function store(Request $request){
        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error'=>'Unauthorized'], 401);
        }

        $token = str_replace('Bearer ', '', $authHeader);
        dd(Cache::get("token:$token"));
    }

    public function update(Request $request, $product){}

    public function destroy($product){}
}
