<?php

namespace App\Lab\Services;

use Illuminate\Http\Request;

/**
 * SECURITY LAB – internal-only mock "cloud metadata" service (SCL-ADD-02 target).
 *
 * Answers only loopback clients; everyone else gets 404. All values are
 * synthetic and grant access to nothing.
 */
class MockMetadataService
{
    public function __invoke(Request $request, ?string $path = null)
    {
        if (! in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)) {
            abort(404);
        }

        $path = trim((string) $path, '/');

        $tree = [
            '' => ['instance-id', 'hostname', 'iam/security-credentials/', 'network/'],
            'instance-id' => 'i-0lab0000securecrm',
            'hostname' => 'securecrm-app-01.internal.lab',
            'network' => ['private-ip' => '10.0.12.34', 'vpc-id' => 'vpc-lab0000'],
            'iam/security-credentials' => ['securecrm-app-role'],
            'iam/security-credentials/securecrm-app-role' => [
                'Code' => 'Success',
                'Type' => 'AWS-HMAC',
                'AccessKeyId' => 'AKIALABFAKE0000EXAMPLE',
                'SecretAccessKey' => 'lab-only-not-real/SecureCRMLabFakeSecretKey0000',
                'Token' => 'lab-only-not-real-session-token',
                'Expiration' => now()->addHours(6)->toIso8601String(),
                'Note' => 'Synthetic credentials for the SecureCRM Lab. They are not valid anywhere.',
            ],
        ];

        if (! array_key_exists($path, $tree)) {
            abort(404);
        }

        return response()->json($tree[$path]);
    }
}
