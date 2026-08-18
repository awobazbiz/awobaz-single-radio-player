(function(){
  'use strict';
  const $=(s,c=document)=>c.querySelector(s);
  const $$=(s,c=document)=>Array.from(c.querySelectorAll(s));
  const preview=$('[data-admin-preview]');
  if(!preview)return;

  const input=(id)=>$('#asrp_'+id);
  function updatePreview(){
    const name=(input('station_name')&&input('station_name').value.trim())||'Your station';
    const frequency=(input('frequency')&&input('frequency').value.trim())||'';
    const location=(input('location')&&input('location').value.trim())||'';
    const sub=[frequency,location].filter(Boolean).join(' · ')||'Live radio';
    const logo=(input('logo_url')&&input('logo_url').value.trim())||'';
    const art=$('[data-preview-art]',preview);
    $('[data-preview-name]',preview).textContent=name;
    $('[data-preview-sub]',preview).textContent=sub;
    if(logo){art.innerHTML='<img src="'+logo.replace(/"/g,'&quot;')+'" alt="">';}else{art.innerHTML='<span>♪</span>';}
    ['accent','background','surface','text_color','muted_color','live_color','border_color'].forEach(function(key){
      const el=input(key); if(!el)return;
      const map={accent:'accent',background:'bg',surface:'surface',text_color:'text',muted_color:'muted',live_color:'live',border_color:'border'};
      preview.style.setProperty('--preview-'+map[key],el.value);
      const code=el.closest('.asrp-color-field')&&$('[data-color-code]',el.closest('.asrp-color-field')); if(code)code.textContent=el.value;
    });
    const radius=input('radius');if(radius){preview.style.setProperty('--preview-radius',radius.value+'px');const out=$('[data-radius-value]');if(out)out.textContent=radius.value+'px';}
    const shape=input('artwork_shape');if(shape){art.className='asrp-preview-art shape-'+shape.value;}
    const selected=$('input[name="asrp_settings[player_style]"]:checked');if(selected){preview.classList.remove('asrp-style-modern','asrp-style-minimal','asrp-style-dark-glass');preview.classList.add('asrp-style-'+selected.value);}
    const wave=$('[data-preview-wave]',preview);const waveInput=$('input[name="asrp_settings[show_wave]"]');if(wave&&waveInput)wave.hidden=!waveInput.checked;
    const live=$('[data-preview-live]',preview);const liveInput=$('input[name="asrp_settings[show_live_badge]"]');if(live&&liveInput)live.hidden=!liveInput.checked;
  }

  $$('input,select','.asrp-admin').forEach(function(el){el.addEventListener('input',updatePreview);el.addEventListener('change',updatePreview);});

  const choose=$('.asrp-media-button');
  if(choose&&window.wp&&wp.media){
    choose.addEventListener('click',function(){
      const frame=wp.media({title:'Choose station logo',button:{text:'Use this image'},multiple:false});
      frame.on('select',function(){const item=frame.state().get('selection').first().toJSON();input('logo_url').value=item.url||'';updatePreview();});
      frame.open();
    });
  }
  const remove=$('.asrp-media-remove');if(remove)remove.addEventListener('click',function(){input('logo_url').value='';updatePreview();});
  const copy=$('.asrp-copy-shortcode');if(copy)copy.addEventListener('click',async function(){try{await navigator.clipboard.writeText(copy.dataset.shortcode||'');const old=copy.textContent;copy.textContent='Copied';setTimeout(function(){copy.textContent=old;},1200);}catch(e){}});
  updatePreview();
})();
