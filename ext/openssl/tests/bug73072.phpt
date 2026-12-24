--TEST--
Bug #73072: Invalid path SNI_server_certs causes segfault
--SKIPIF--
<?php
if (!extension_loaded("openssl")) die("skip openssl not loaded");
?>
--FILE--
<?php
$certFile = __DIR__ . DIRECTORY_SEPARATOR . 'bug73072-domain1.pem.tmp';
$cacertFile = __DIR__ . DIRECTORY_SEPARATOR . 'bug73072-ca.pem.tmp';

$serverCode = <<<'CODE'
    $flags = STREAM_SERVER_BIND|STREAM_SERVER_LISTEN;
    $ctx = stream_context_create(['ssl' => [
	'SNI_server_certs' => [
	    "domain1.com" => __DIR__ . "/bug73072-domain1.pem.tmp",
	    "domain2.com" => __DIR__ . "/not_existing.pem",
	]
    ]]);

    $server = stream_socket_server('tls://127.0.0.1:64322', $errno, $errstr, $flags, $ctx);

    phpt_notify();
    @stream_socket_accept($server, 3);
    // if there is a segfault, this won't be called
    fwrite(STDERR, "done\n");
CODE;

$clientCode = <<<'CODE'
    $flags = STREAM_CLIENT_CONNECT;
    $ctxArr = [
	'cafile' => __DIR__ . '/bug73072-domain1.pem.tmp',
	'capture_peer_cert' => true
    ];

    phpt_wait();

    $ctxArr['peer_name'] = 'domain1.com';
    $ctx = stream_context_create(['ssl' => $ctxArr]);
    @stream_socket_client("tls://127.0.0.1:64322", $errno, $errstr, 1, $flags, $ctx);
CODE;

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveCaCert($cacertFile);
$certificateGenerator->saveNewCertAsFileWithKey("domain1.com", $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'bug73072-domain1.pem.tmp');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'bug73072-ca.pem.tmp');
?>
--EXPECT--
done
