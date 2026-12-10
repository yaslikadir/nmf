<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8"><title>Barkod</title>
<style>
@page{size:20mm 10mm;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0;width:20mm;height:10mm;overflow:hidden}body{font-family:Arial,sans-serif;text-align:center;background:#fff}.container{width:20mm;height:10mm;padding:.7mm;display:flex;flex-direction:column;align-items:center;justify-content:center;overflow:hidden}.param-name{width:19mm;font-size:6.2px;line-height:1.1;font-weight:bold;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-transform:uppercase;margin-bottom:1mm}.code-text{width:19mm;font-size:6.2px;line-height:1.1;font-weight:bold;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>
</head><body><div class="container"><div class="param-name fit-text">{{ $sample->analysis_summary ?? 'NUMUNE' }}</div><div class="code-text fit-text">{{ $sample->barcode }}</div></div><script>function fitText(el){let size=6.2;el.style.fontSize=size+"px";while(el.scrollWidth>el.clientWidth&&size>4){size-=.2;el.style.fontSize=size+"px"}}window.addEventListener("load",function(){document.querySelectorAll(".fit-text").forEach(fitText);setTimeout(function(){window.print()},100)});</script></body></html>
