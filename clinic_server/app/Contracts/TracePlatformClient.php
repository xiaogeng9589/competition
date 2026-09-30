<?php

namespace App\Contracts;

interface TracePlatformClient
{
    /**
     * @return array{success:bool,status:string,code:string,message:string,request_id:string,data:array<string,mixed>,elapsed_ms:int}
     */
    public function submit(string $transactionCode, array $payload, string $requestId): array;
}
