<?php
namespace CypherX\Services;
class MpesaService {
    private string $consumerKey,$consumerSecret,$shortcode,$passkey,$env,$baseUrl;
    public function __construct(){
        $this->consumerKey=$_ENV['MPESA_CONSUMER_KEY']??'';
        $this->consumerSecret=$_ENV['MPESA_CONSUMER_SECRET']??'';
        $this->shortcode=$_ENV['MPESA_SHORTCODE']??'';
        $this->passkey=$_ENV['MPESA_PASSKEY']??'';
        $this->env=$_ENV['MPESA_ENV']??'sandbox';
        $this->baseUrl=$this->env==='production'?'https://api.safaricom.co.ke':'https://sandbox.safaricom.co.ke';
    }
    public function getToken():?string{
        $cred=base64_encode($this->consumerKey.':'.$this->consumerSecret);
        $ch=curl_init($this->baseUrl.'/oauth/v1/generate?grant_type=client_credentials');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>["Authorization: Basic $cred"],CURLOPT_SSL_VERIFYPEER=>false]);
        $res=curl_exec($ch); curl_close($ch);
        return json_decode($res,true)['access_token']??null;
    }
    public function stkPush(string $phone,float $amount,string $invoiceNum):array{
        $token=$this->getToken();
        if(!$token) return['success'=>false,'message'=>'M-Pesa auth failed'];
        $phone=$this->formatPhone($phone);
        if(!$phone) return['success'=>false,'message'=>'Invalid phone number'];
        $ts=date('YmdHis');
        $pass=base64_encode($this->shortcode.$this->passkey.$ts);
        $payload=['BusinessShortCode'=>$this->shortcode,'Password'=>$pass,'Timestamp'=>$ts,'TransactionType'=>'CustomerPayBillOnline','Amount'=>(int)ceil($amount),'PartyA'=>$phone,'PartyB'=>$this->shortcode,'PhoneNumber'=>$phone,'CallBackURL'=>$_ENV['MPESA_CALLBACK_URL'],'AccountReference'=>$invoiceNum,'TransactionDesc'=>"Payment for $invoiceNum - CypherX"];
        $ch=curl_init($this->baseUrl.'/mpesa/stkpush/v1/processrequest');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_HTTPHEADER=>["Authorization: Bearer $token",'Content-Type: application/json'],CURLOPT_SSL_VERIFYPEER=>false]);
        $res=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        $data=json_decode($res,true);
        if($code===200&&isset($data['CheckoutRequestID'])) return['success'=>true,'checkout_id'=>$data['CheckoutRequestID'],'message'=>'STK Push sent'];
        return['success'=>false,'message'=>$data['errorMessage']??$data['ResultDesc']??'STK Push failed'];
    }
    private function formatPhone(string $p):?string{
        $p=preg_replace('/\D/','',$p);
        if(strlen($p)===9) $p='254'.$p;
        if(strlen($p)===10) $p='254'.substr($p,1);
        if(strlen($p)===12&&str_starts_with($p,'254')) return $p;
        return null;
    }
}
