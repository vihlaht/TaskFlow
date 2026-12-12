<?php
/** Fetch and briefly cache Philippine public holidays from Nager.Date's REST API. */
function taskflow_public_holidays(int $year): array
{
    if($year<2000||$year>2100) return ['items'=>[],'available'=>false,'cached'=>false];
    $cached=$_SESSION['holiday_api_cache'][$year]??null;
    if(is_array($cached)&&isset($cached['time'],$cached['items'])&&time()-(int)$cached['time']<21600) {
        return ['items'=>$cached['items'],'available'=>true,'cached'=>true];
    }
    $url="https://nagerholidays.com/api/v4/Holidays/PH/$year";
    $body=false;
    if(function_exists('curl_init')) {
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_USERAGENT=>'TaskFlow student calendar']);
        $response=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
        if($response!==false&&$status>=200&&$status<300) $body=$response;
    } elseif(ini_get('allow_url_fopen')) {
        $context=stream_context_create(['http'=>['timeout'=>8,'ignore_errors'=>true,'header'=>"User-Agent: TaskFlow student calendar\r\n"]]);
        $response=@file_get_contents($url,false,$context);
        $status=0; foreach($http_response_header??[] as $header) if(preg_match('~^HTTP/\S+\s+(\d{3})~',$header,$m)) $status=(int)$m[1];
        if($response!==false&&$status>=200&&$status<300) $body=$response;
    }
    if(is_string($body)) {
        $data=json_decode($body,true);
        if(is_array($data)) {
            $items=[];
            foreach($data as $holiday) {
                if(!is_array($holiday)||!preg_match('/^'.preg_quote((string)$year,'/').'-\d{2}-\d{2}$/',(string)($holiday['date']??''))) continue;
                $types=$holiday['holidayTypes']??[];
                if(!is_array($types)||(!in_array('Public',$types,true)&&empty($holiday['nationalHoliday']))) continue;
                $items[]=['date'=>$holiday['date'],'name'=>trim((string)($holiday['name']??''))?:'Public holiday'];
            }
            $_SESSION['holiday_api_cache'][$year]=['time'=>time(),'items'=>$items];
            return ['items'=>$items,'available'=>true,'cached'=>false];
        }
    }
    if(is_array($cached)&&isset($cached['items'])) return ['items'=>$cached['items'],'available'=>false,'cached'=>true];
    return ['items'=>[],'available'=>false,'cached'=>false];
}
