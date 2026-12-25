<?php

use App\Models\Doctor;

if (! function_exists('currentDoctor')) {
    /**
     * Return the currently resolved doctor tenant for this request/context, if bound.
     */
    function currentDoctor(): ?Doctor
    {
        if (app()->bound('currentDoctor')) {
            $doctor = app('currentDoctor');

            return $doctor instanceof Doctor ? $doctor : null;
        }

        return null;
    }
}
