<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('workspace.clinic.{clinicId}.chat.{userId}', function ($user, $clinicId, $userId) {
    return (int) $user->id === (int) $userId && $user->canAccessClinic((int) $clinicId);
});

Broadcast::channel('workspace.clinic.{clinicId}.notification.{userId}', function ($user, $clinicId, $userId) {
    return (int) $user->id === (int) $userId && $user->canAccessClinic((int) $clinicId);
});

Broadcast::channel('workspace.clinic.{clinicId}.registers', function ($user, $clinicId) {
    return $user->canAccessClinic((int) $clinicId);
});
