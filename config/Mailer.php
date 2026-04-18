<?php

/**
 * SMTP Mailer Class using PHP Standard Library only
 * Implements STARTTLS authentication for Gmail and other SMTP servers
 */
class Mailer {
    private $host;
    private $port;
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $socket;
    private $debug = false;

    public function __construct() {
        // Load SMTP configuration from environment
        $this->host = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
        $this->port = getenv('SMTP_PORT') ?: 587;
        $this->username = getenv('SMTP_USER') ?: '';
        $this->password = getenv('SMTP_PASS') ?: '';
        $this->fromEmail = getenv('SMTP_FROM_EMAIL') ?: $this->username;
        $this->fromName = getenv('SMTP_FROM_NAME') ?: 'Camagru';
    }

    /**
     * Send email using SMTP with STARTTLS
     */
    public function send($to, $subject, $message) {
        try {
            // Connect to SMTP server
            $this->connect();
            
            // SMTP handshake
            $this->command("EHLO " . $this->host, 250);
            
            // Start TLS encryption
            $this->command("STARTTLS", 220);
            
            // Enable crypto
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("Failed to enable TLS encryption");
            }
            
            // EHLO again after STARTTLS
            $this->command("EHLO " . $this->host, 250);
            
            // Authenticate
            $this->command("AUTH LOGIN", 334);
            $this->command(base64_encode($this->username), 334);
            $this->command(base64_encode($this->password), 235);
            
            // Send email
            $this->command("MAIL FROM: <{$this->fromEmail}>", 250);
            $this->command("RCPT TO: <{$to}>", 250);
            $this->command("DATA", 354);
            
            // Email headers and body
            $emailData = $this->buildEmail($to, $subject, $message);
            $this->command($emailData . "\r\n.", 250);
            
            // Quit
            $this->command("QUIT", 221);
            $this->close();
            
            return true;
            
        } catch (Exception $e) {
            $this->close();
            // error_log("SMTP Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Connect to SMTP server
     */
    private function connect() {
        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, 30);
        
        if (!$this->socket) {
            throw new Exception("Cannot connect to SMTP server: $errstr ($errno)");
        }
        
        // Set timeout
        stream_set_timeout($this->socket, 30);
        
        // Read welcome message
        $this->getResponse(220);
    }

    /**
     * Send SMTP command and verify response
     */
    private function command($command, $expectedCode) {
        if ($this->debug) {
            // error_log("SMTP Command: $command");
        }
        
        fwrite($this->socket, $command . "\r\n");
        return $this->getResponse($expectedCode);
    }

    /**
     * Read server response and verify code
     */
    private function getResponse($expectedCode) {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            
            if ($this->debug) {
                // error_log("SMTP Response: " . trim($line));
            }
            
            // Check if this is the last line (no dash after code)
            if (preg_match('/^(\d{3}) /', $line, $matches)) {
                $code = (int)$matches[1];
                
                if ($code !== $expectedCode) {
                    throw new Exception("SMTP Error: Expected $expectedCode, got $code - $response");
                }
                
                return $response;
            }
        }
        
        throw new Exception("No response from SMTP server");
    }

    /**
     * Build email with headers
     */
    private function buildEmail($to, $subject, $message) {
        $boundary = md5(uniqid(time()));
        
        $headers = [
            "From: {$this->fromName} <{$this->fromEmail}>",
            "To: <{$to}>",
            "Subject: {$subject}",
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            "Date: " . date('r'),
            "Message-ID: <" . md5(uniqid()) . "@{$this->host}>",
        ];
        
        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= strip_tags($message) . "\r\n\r\n";
        
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= $message . "\r\n\r\n";
        
        $body .= "--{$boundary}--";
        
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    /**
     * Close socket connection
     */
    private function close() {
        if ($this->socket) {
            @fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Enable debug mode
     */
    public function setDebug($debug) {
        $this->debug = $debug;
    }
}
