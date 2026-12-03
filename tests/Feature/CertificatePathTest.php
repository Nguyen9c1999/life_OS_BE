<?php

namespace Tests\Feature;

use App\Support\CertificatePath;
use Tests\TestCase;

class CertificatePathTest extends TestCase
{
    public function test_relative_ca_is_resolved_from_the_backend_root_not_the_request_working_directory(): void
    {
        $this->assertSame(base_path('certs/isrgrootx1.pem'), CertificatePath::resolve('certs/isrgrootx1.pem'));
    }

    public function test_absolute_ca_paths_are_preserved(): void
    {
        foreach (['C:/certs/root.pem', '/etc/ssl/certs/root.pem', 'C:'.chr(92).'certs'.chr(92).'root.pem'] as $path) {
            $this->assertSame($path, CertificatePath::resolve($path));
        }
    }

    public function test_empty_ca_keeps_local_mysql_without_tls_configuration(): void
    {
        $this->assertNull(CertificatePath::resolve(null));
        $this->assertNull(CertificatePath::resolve('  '));
    }
}
