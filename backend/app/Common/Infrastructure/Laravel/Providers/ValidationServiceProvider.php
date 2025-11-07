<?php

namespace App\Common\Infrastructure\Laravel\Providers;

// use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class ValidationServiceProvider extends ServiceProvider
{
    public function boot()
    {
        //        Validator::resolver(function ($translator, $data, $rules, $messages) {
        //            return new CustomValidator($translator, $data, $rules, $messages);
        //        });
    }
}
