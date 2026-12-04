(function(global) {
  'use strict';
  const devices=['desktop','tablet','mobile'];
  const lengths=["gridCellRadius","gridCellBorderWidth","flexColumnRadius","flexColumnBorderWidth","contentFlexPaddingTop","contentFlexPaddingRight","contentFlexPaddingBottom","contentFlexPaddingLeft","gridTrackRowSize", "gridTrackColumnSize", "gridCellWidth", "gridCellHeight", "flexColumnWidth", "flexColumnHeight", "contentFlexWidth", "contentFlexHeight"] .concat(["gridCellPaddingTop","gridCellPaddingRight","gridCellPaddingBottom","gridCellPaddingLeft","gridCellMaxHeight","gridCellMinWidth","gridCellMaxWidth","flexColumnMinWidth","flexColumnMaxWidth","flexColumnMinHeight","flexColumnMaxHeight","flexColumnBasis","contentFlexMaxHeight","contentFlexMinWidth","contentFlexMaxWidth",'gridCellPadding','gridCellMinHeight','contentFlexMinHeight','outerFlexColumnGap','outerFlexRowGap','contentFlexColumnGap','width','height','minWidth','maxWidth','minHeight','maxHeight','marginTop','marginRight','marginBottom','marginLeft','paddingTop','paddingRight','paddingBottom','paddingLeft','fontSize','letterSpacing','gap','contentFlexBasis','flexItemBasis','gridRowGap','gridColumnGap','contentFlexRowGap']);
  const plain=v=>v!==null&&typeof v==='object'&&!Array.isArray(v)&&[Object.prototype,null].includes(Object.getPrototypeOf(v));
  function sanitize(input) {
    if(!plain(input)||Object.keys(input).length>5)return false;
    const out={};
    for(const [key,value] of Object.entries(input)) {
      if(!plain(value))return false;
      if(key==='breakpoints') {
        if(Object.keys(value).some(k=>!['tablet','mobile'].includes(k)))return false;
        const tablet=value.tablet??1024,mobile=value.mobile??767;
        if(!Number.isInteger(tablet)||!Number.isInteger(mobile)||mobile<320||tablet>2400||tablet<481||mobile>=tablet)return false;
        out[key]={tablet,mobile};continue;
      }
      if(!devices.includes(key)||Object.keys(value).length>192)return false;
      const clean={};
      for(const [name,v] of Object.entries(value)) {
        if(lengths.includes(name)) {
          if(typeof v!=='string'||v.length>24)return false;
          const negative=name.startsWith('margin')||name==='letterSpacing';
          if(v==='auto'&&['width','height','minWidth','maxWidth','minHeight','maxHeight','marginTop','marginRight','marginBottom','marginLeft','contentFlexBasis','flexItemBasis','flexColumnBasis'].includes(name)){clean[name]=v;continue;}
          const m=v.match(/^(-?(?:\d+(?:\.\d+)?|\.\d+))(px|%|em|rem|vw|vh)$/);
          if(!m||Math.abs(Number(m[1]))>4096||(!negative&&Number(m[1])<0))return false;
        } else if(["contentFlexGrow","contentFlexShrink","flexItemGrow","flexItemShrink","flexColumnGrow","flexColumnShrink"].includes(name)) {if(typeof v!=='number'||!Number.isFinite(v)||v<0||v>100)return false;
        } else if(name==='flexItemAlign') {if(!['auto','stretch','flex-start','center','flex-end','baseline'].includes(v))return false;
        } else if(name==='lineHeight') {if(typeof v!=='number'||!Number.isFinite(v)||v<0.5||v>5)return false;
        } else if(name==='fontWeight') {if(!['normal','bold','100','200','300','400','500','600','700','800','900'].includes(v))return false;
        } else if(name==='fontFamily') {if(!['inherit','Arial, sans-serif','Georgia, serif','Verdana, sans-serif','system-ui, sans-serif'].includes(v))return false;
        } else if(name==='fontStyle') {if(!['normal','italic'].includes(v))return false;
        } else if(name==='order') {if(!Number.isInteger(v)||Math.abs(v)>1000)return false;
        } else if(name==='columns') {if(!Number.isInteger(v)||v<1||v>12)return false;
        } else if(name==='hidden') {if(typeof v!=='boolean')return false;
        } else if(name==='textAlign') {if(!['left','center','right','justify'].includes(v))return false;
        } else if(name==='alignItems') {if(!['start','center','end','stretch'].includes(v))return false;
        } else if(['flexDirection','contentFlexDirection'].includes(name)) {if(!['row','column','row-reverse','column-reverse'].includes(v))return false;
        } else if(['flexWrap','contentFlexWrap'].includes(name)) {if(!['nowrap','wrap','wrap-reverse'].includes(v))return false;
        } else if(['justifyContent','contentFlexJustify'].includes(name)) {if(!['flex-start','center','flex-end','space-between','space-around','space-evenly'].includes(v))return false;
        } else if(name==='contentFlexAlign') {if(!['stretch','flex-start','center','flex-end'].includes(v))return false;
        } else if(name==='gridJustifyItems') {if(!['start','center','end','stretch'].includes(v))return false;
        } else if(name==="gridAutoFlow") {if(!["row","column","row dense","column dense"].includes(v))return false;
        } else if(name==="gridAlignContent") {if(!["start","center","end","stretch","space-between","space-around","space-evenly"].includes(v))return false;
        } else if(name==="gridJustifyContent") {if(!["start","center","end","stretch","space-between","space-around","space-evenly"].includes(v))return false;
        } else if(name==="flexAlignContent") {if(!["stretch","flex-start","center","flex-end","space-between","space-around","space-evenly"].includes(v))return false;
        } else if(name==="contentFlexAlignContent") {if(!["stretch","flex-start","center","flex-end","space-between","space-around","space-evenly"].includes(v))return false;
        } else if(name==="gridAutoRows") {if(!["auto","min-content","max-content","1fr","minmax(0,1fr)"].includes(v))return false;
        } else if(name==="gridAutoColumns") {if(!["auto","min-content","max-content","1fr","minmax(0,1fr)"].includes(v))return false;
        } else if(name==='gridRows') {if(!Number.isInteger(v)||v<1||v>12)return false;
        } else if(name==="gridAlignItems") {if(!["start","center","end","stretch","baseline"].includes(v))return false;
        } else if(name==="outerFlexAlign") {if(!["stretch","flex-start","center","flex-end","baseline"].includes(v))return false;
        } else if(name==="gridCellAlignSelf") {if(!["auto","start","end","center","stretch","baseline"].includes(v))return false;
        } else if(name==="gridCellJustifySelf") {if(!["auto","start","end","center","stretch"].includes(v))return false;
        } else if(name==="gridCellOverflow") {if(!["visible","hidden","auto","clip"].includes(v))return false;
        } else if(name==="flexColumnAlignSelf") {if(!["auto","stretch","flex-start","center","flex-end","baseline"].includes(v))return false;
        } else if(name==="flexColumnOverflow") {if(!["visible","hidden","auto","clip"].includes(v))return false;
        } else if(name==="contentFlexOverflow") {if(!["visible","hidden","auto","clip"].includes(v))return false;
        } else if(name==="gridOverflow") {if(!["visible","hidden","auto","clip"].includes(v))return false;
        } else if(name==="outerFlexOverflow") {if(!["visible","hidden","auto","clip"].includes(v))return false;
        } else if(name==="gridCellBorderStyle") {if(!["none", "solid", "dashed", "dotted", "double"].includes(v))return false;
        } else if(name==="gridCellBoxSizing") {if(!["border-box", "content-box"].includes(v))return false;
        } else if(name==="gridCellOverflowX") {if(!["visible", "hidden", "auto", "scroll", "clip"].includes(v))return false;
        } else if(name==="gridCellOverflowY") {if(!["visible", "hidden", "auto", "scroll", "clip"].includes(v))return false;
        } else if(name==="gridCellWordBreak") {if(!["normal", "break-all", "keep-all"].includes(v))return false;
        } else if(name==="gridCellOverflowWrap") {if(!["normal", "break-word", "anywhere"].includes(v))return false;
        } else if(name==="flexColumnBorderStyle") {if(!["none", "solid", "dashed", "dotted", "double"].includes(v))return false;
        } else if(name==="flexColumnBoxSizing") {if(!["border-box", "content-box"].includes(v))return false;
        } else if(name==="flexColumnOverflowX") {if(!["visible", "hidden", "auto", "scroll", "clip"].includes(v))return false;
        } else if(name==="flexColumnOverflowY") {if(!["visible", "hidden", "auto", "scroll", "clip"].includes(v))return false;
        } else if(name==="flexColumnWordBreak") {if(!["normal", "break-all", "keep-all"].includes(v))return false;
        } else if(name==="flexColumnOverflowWrap") {if(!["normal", "break-word", "anywhere"].includes(v))return false;
        } else if(name==="contentFlexBoxSizing") {if(!["border-box", "content-box"].includes(v))return false;
        } else if(name==="contentFlexOverflowX") {if(!["visible", "hidden", "auto", "scroll", "clip"].includes(v))return false;
        } else if(name==="contentFlexOverflowY") {if(!["visible", "hidden", "auto", "scroll", "clip"].includes(v))return false;
        } else if(name==="contentFlexWordBreak") {if(!["normal", "break-all", "keep-all"].includes(v))return false;
        } else if(name==="contentFlexOverflowWrap") {if(!["normal", "break-word", "anywhere"].includes(v))return false;
        } else if(name==='gridCellBackgroundColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='gridCellBorderColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='gridCellTextColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='gridCellTextAlign') {if(!["start", "end", "left", "right", "center", "justify"].includes(v))return false;
        } else if(name==='gridCellWhiteSpace') {if(!["normal", "nowrap", "pre", "pre-wrap", "pre-line", "break-spaces"].includes(v))return false;
        } else if(name==='gridCellTextTransform') {if(!["none", "uppercase", "lowercase", "capitalize"].includes(v))return false;
        } else if(name==='gridCellTextDecoration') {if(!["none", "underline", "overline", "line-through"].includes(v))return false;
        } else if(name==='gridCellAspectRatio') {if(!["auto", "1 / 1", "4 / 3", "3 / 2", "16 / 9", "9 / 16", "2 / 1"].includes(v))return false;
        } else if(name==='flexColumnBackgroundColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='flexColumnBorderColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='flexColumnTextColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='flexColumnTextAlign') {if(!["start", "end", "left", "right", "center", "justify"].includes(v))return false;
        } else if(name==='flexColumnWhiteSpace') {if(!["normal", "nowrap", "pre", "pre-wrap", "pre-line", "break-spaces"].includes(v))return false;
        } else if(name==='flexColumnTextTransform') {if(!["none", "uppercase", "lowercase", "capitalize"].includes(v))return false;
        } else if(name==='flexColumnTextDecoration') {if(!["none", "underline", "overline", "line-through"].includes(v))return false;
        } else if(name==='flexColumnAspectRatio') {if(!["auto", "1 / 1", "4 / 3", "3 / 2", "16 / 9", "9 / 16", "2 / 1"].includes(v))return false;
        } else if(name==='contentFlexBackgroundColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='contentFlexBorderColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='contentFlexTextColor') {if(typeof v!=='string'||!/^#[0-9a-fA-F]{6}$/.test(v))return false;
        } else if(name==='contentFlexTextAlign') {if(!["start", "end", "left", "right", "center", "justify"].includes(v))return false;
        } else if(name==='contentFlexWhiteSpace') {if(!["normal", "nowrap", "pre", "pre-wrap", "pre-line", "break-spaces"].includes(v))return false;
        } else if(name==='contentFlexTextTransform') {if(!["none", "uppercase", "lowercase", "capitalize"].includes(v))return false;
        } else if(name==='contentFlexTextDecoration') {if(!["none", "underline", "overline", "line-through"].includes(v))return false;
        } else if(name==='contentFlexAspectRatio') {if(!["auto", "1 / 1", "4 / 3", "3 / 2", "16 / 9", "9 / 16", "2 / 1"].includes(v))return false;
        } else if(name==='gridCellIsolation') {if(!["auto", "isolate"].includes(v))return false;
        } else if(name==='objectFit') {if(!['contain','cover','fill','scale-down','none'].includes(v))return false;
        } else return false;
        clean[name]=v;
      }
      out[key]=clean;
    }
    return out;
  }
  function strip(item){if(!plain(item))return item;const copy={...item};delete copy.sageResponsive;return copy;}
  function effective(data,device){const out={};for(const d of devices){Object.assign(out,data?.[d]||{});if(d===device)break;}return out;}
  // Transfer only validated presentation metadata; breakpoints remain untouched.
  function transfer(data,source,target,{resolved=false,replace=false}={}) {
    const clean=sanitize(data);
    if(!clean||!devices.includes(source)||!devices.includes(target)||source===target)return false;
    const values=resolved?effective(clean,source):(clean[source]||{});
    const next={...clean,[target]:{...(replace?{}:(clean[target]||{})),...values}};
    return sanitize(next);
  }
  function css(data,selector,forceDevice) {
    let css='';const bp=data.breakpoints||{tablet:1024,mobile:767};
    for(const device of devices) {
      const v=data[device]||{},rules=[],type=[],inner=[],media=[],flex=[],contentFlex=[],contentSizing=[],grid=[],gridCells=[],flexCells=[];
      for(const [name,value] of Object.entries(v)) {
        const prop=name.replace(/[A-Z]/g,c=>'-'+c.toLowerCase());
        if(name==='hidden')rules.push('display:'+(value?'none':'block')+'!important');
        else if(name==='columns')inner.push('grid-template-columns:repeat('+value+',minmax(0,1fr))!important');
        else if(['gridRowGap','gridColumnGap','gridJustifyItems'].includes(name))grid.push(({gridRowGap:'row-gap',gridColumnGap:'column-gap',gridJustifyItems:'justify-items'})[name]+':'+value+'!important');
        else if(name==="gridAutoFlow")grid.push("grid-auto-flow:"+value+'!important');
        else if(name==="gridAlignContent")grid.push("align-content:"+value+'!important');
        else if(name==="gridJustifyContent")grid.push("justify-content:"+value+'!important');
        else if(name==="flexAlignContent")flex.push("align-content:"+value+'!important');
        else if(name==="contentFlexAlignContent")contentFlex.push("align-content:"+value+'!important');
        else if(name==="contentFlexRowGap")contentFlex.push("row-gap:"+value+'!important');
        else if(name==="contentFlexColumnGap")contentFlex.push("column-gap:"+value+'!important');
        else if(name==="gridAutoRows"){grid.push("grid-auto-rows:"+value+'!important');}
        else if(name==="gridAutoColumns"){grid.push("grid-auto-columns:"+value+'!important');}
        else if(name==="gridRows"){grid.push("grid-template-rows:"+'repeat('+value+',minmax(0,1fr))'+'!important');}
        else if(name==="gridAlignItems"){grid.push("align-items:"+value+'!important');}
        else if(name==="outerFlexRowGap"){flex.push("row-gap:"+value+'!important');}
        else if(name==="outerFlexColumnGap"){flex.push("column-gap:"+value+'!important');flex.push('--sage-columns-gap:'+value+'!important');}
        else if(name==="outerFlexAlign"){flex.push("align-items:"+value+'!important');}
        else if(name==="contentFlexMinHeight"){contentFlex.push("min-height:"+value+'!important');}
        else if(name==="gridCellMinHeight"){gridCells.push("min-height:"+value+'!important');}
        else if(name==="gridCellPadding"){gridCells.push("padding:"+value+'!important');}
        else if(name==="gridCellWidth")gridCells.push("width:"+value+'!important');
        else if(name==="gridCellHeight")gridCells.push("height:"+value+'!important');
        else if(name==="flexColumnWidth")flexCells.push("width:"+value+'!important');
        else if(name==="flexColumnHeight")flexCells.push("height:"+value+'!important');
        else if(name==="contentFlexWidth")contentFlex.push("width:"+value+'!important');
        else if(name==="contentFlexHeight")contentFlex.push("height:"+value+'!important');
        else if(name==="gridTrackRowSize"){ /* emitted after preset rules */ }
        else if(name==="gridTrackColumnSize"){ /* emitted after preset rules */ }
        else if(name==="gridCellPaddingTop")gridCells.push("padding-top:"+value+'!important');
        else if(name==="gridCellPaddingRight")gridCells.push("padding-right:"+value+'!important');
        else if(name==="gridCellPaddingBottom")gridCells.push("padding-bottom:"+value+'!important');
        else if(name==="gridCellPaddingLeft")gridCells.push("padding-left:"+value+'!important');
        else if(name==="gridCellMaxHeight")gridCells.push("max-height:"+value+'!important');
        else if(name==="gridCellMinWidth")gridCells.push("min-width:"+value+'!important');
        else if(name==="gridCellMaxWidth")gridCells.push("max-width:"+value+'!important');
        else if(name==="gridCellAlignSelf")gridCells.push("align-self:"+value+'!important');
        else if(name==="gridCellJustifySelf")gridCells.push("justify-self:"+value+'!important');
        else if(name==="gridCellOverflow")gridCells.push("overflow:"+value+'!important');
        else if(name==="flexColumnMinWidth")flexCells.push("min-width:"+value+'!important');
        else if(name==="flexColumnMaxWidth")flexCells.push("max-width:"+value+'!important');
        else if(name==="flexColumnMinHeight")flexCells.push("min-height:"+value+'!important');
        else if(name==="flexColumnMaxHeight")flexCells.push("max-height:"+value+'!important');
        else if(name==="flexColumnGrow")flexCells.push("flex-grow:"+value+'!important');
        else if(name==="flexColumnShrink")flexCells.push("flex-shrink:"+value+'!important');
        else if(name==="flexColumnBasis")flexCells.push("flex-basis:"+value+'!important');
        else if(name==="flexColumnAlignSelf")flexCells.push("align-self:"+value+'!important');
        else if(name==="flexColumnOverflow")flexCells.push("overflow:"+value+'!important');
        else if(name==="contentFlexMaxHeight")contentFlex.push("max-height:"+value+'!important');
        else if(name==="contentFlexMinWidth")contentFlex.push("min-width:"+value+'!important');
        else if(name==="contentFlexMaxWidth")contentFlex.push("max-width:"+value+'!important');
        else if(name==="contentFlexOverflow")contentFlex.push("overflow:"+value+'!important');
        else if(name==="gridOverflow")grid.push("overflow:"+value+'!important');
        else if(name==="outerFlexOverflow")flex.push("overflow:"+value+'!important');
        else if(name==='gridCellRadius')gridCells.push('border-radius:'+value+'!important');
        else if(name==='gridCellBorderWidth')gridCells.push('border-width:'+value+'!important');
        else if(name==='gridCellBorderStyle')gridCells.push('border-style:'+value+'!important');
        else if(name==='gridCellBoxSizing')gridCells.push('box-sizing:'+value+'!important');
        else if(name==='gridCellOverflowX')gridCells.push('overflow-x:'+value+'!important');
        else if(name==='gridCellOverflowY')gridCells.push('overflow-y:'+value+'!important');
        else if(name==='gridCellWordBreak')gridCells.push('word-break:'+value+'!important');
        else if(name==='gridCellOverflowWrap')gridCells.push('overflow-wrap:'+value+'!important');
        else if(name==='flexColumnRadius')flexCells.push('border-radius:'+value+'!important');
        else if(name==='flexColumnBorderWidth')flexCells.push('border-width:'+value+'!important');
        else if(name==='flexColumnBorderStyle')flexCells.push('border-style:'+value+'!important');
        else if(name==='flexColumnBoxSizing')flexCells.push('box-sizing:'+value+'!important');
        else if(name==='flexColumnOverflowX')flexCells.push('overflow-x:'+value+'!important');
        else if(name==='flexColumnOverflowY')flexCells.push('overflow-y:'+value+'!important');
        else if(name==='flexColumnWordBreak')flexCells.push('word-break:'+value+'!important');
        else if(name==='flexColumnOverflowWrap')flexCells.push('overflow-wrap:'+value+'!important');
        else if(name==='contentFlexPaddingTop')contentFlex.push('padding-top:'+value+'!important');
        else if(name==='contentFlexPaddingRight')contentFlex.push('padding-right:'+value+'!important');
        else if(name==='contentFlexPaddingBottom')contentFlex.push('padding-bottom:'+value+'!important');
        else if(name==='contentFlexPaddingLeft')contentFlex.push('padding-left:'+value+'!important');
        else if(name==='contentFlexBoxSizing')contentFlex.push('box-sizing:'+value+'!important');
        else if(name==='contentFlexOverflowX')contentFlex.push('overflow-x:'+value+'!important');
        else if(name==='contentFlexOverflowY')contentFlex.push('overflow-y:'+value+'!important');
        else if(name==='contentFlexWordBreak')contentFlex.push('word-break:'+value+'!important');
        else if(name==='contentFlexOverflowWrap')contentFlex.push('overflow-wrap:'+value+'!important');
        else if(name==='gridCellBackgroundColor')gridCells.push('background-color:'+value+'!important');
        else if(name==='gridCellBorderColor')gridCells.push('border-color:'+value+'!important');
        else if(name==='gridCellTextColor')gridCells.push('color:'+value+'!important');
        else if(name==='gridCellTextAlign')gridCells.push('text-align:'+value+'!important');
        else if(name==='gridCellWhiteSpace')gridCells.push('white-space:'+value+'!important');
        else if(name==='gridCellTextTransform')gridCells.push('text-transform:'+value+'!important');
        else if(name==='gridCellTextDecoration')gridCells.push('text-decoration-line:'+value+'!important');
        else if(name==='gridCellAspectRatio')gridCells.push('aspect-ratio:'+value+'!important');
        else if(name==='flexColumnBackgroundColor')flexCells.push('background-color:'+value+'!important');
        else if(name==='flexColumnBorderColor')flexCells.push('border-color:'+value+'!important');
        else if(name==='flexColumnTextColor')flexCells.push('color:'+value+'!important');
        else if(name==='flexColumnTextAlign')flexCells.push('text-align:'+value+'!important');
        else if(name==='flexColumnWhiteSpace')flexCells.push('white-space:'+value+'!important');
        else if(name==='flexColumnTextTransform')flexCells.push('text-transform:'+value+'!important');
        else if(name==='flexColumnTextDecoration')flexCells.push('text-decoration-line:'+value+'!important');
        else if(name==='flexColumnAspectRatio')flexCells.push('aspect-ratio:'+value+'!important');
        else if(name==='contentFlexBackgroundColor')contentFlex.push('background-color:'+value+'!important');
        else if(name==='contentFlexBorderColor')contentFlex.push('border-color:'+value+'!important');
        else if(name==='contentFlexTextColor')contentFlex.push('color:'+value+'!important');
        else if(name==='contentFlexTextAlign')contentFlex.push('text-align:'+value+'!important');
        else if(name==='contentFlexWhiteSpace')contentFlex.push('white-space:'+value+'!important');
        else if(name==='contentFlexTextTransform')contentFlex.push('text-transform:'+value+'!important');
        else if(name==='contentFlexTextDecoration')contentFlex.push('text-decoration-line:'+value+'!important');
        else if(name==='contentFlexAspectRatio')contentFlex.push('aspect-ratio:'+value+'!important');
        else if(name==='gridCellIsolation')gridCells.push('isolation:'+value+'!important');
        else if(name==='objectFit')media.push('object-fit:'+value+'!important');
        else if(['fontSize','lineHeight','letterSpacing','textAlign','fontWeight','fontFamily','fontStyle'].includes(name))type.push(prop+':'+value+'!important');
        else if(['flexDirection','flexWrap','justifyContent'].includes(name))flex.push(prop+':'+value+'!important');
        else if(['flexItemGrow','flexItemShrink','flexItemBasis','flexItemAlign'].includes(name))rules.push(({flexItemGrow:'flex-grow',flexItemShrink:'flex-shrink',flexItemBasis:'flex-basis',flexItemAlign:'align-self'})[name]+':'+value+'!important');
        else if(['contentFlexGrow','contentFlexShrink','contentFlexBasis'].includes(name))contentSizing.push(({contentFlexGrow:'flex-grow',contentFlexShrink:'flex-shrink',contentFlexBasis:'flex-basis'})[name]+':'+value+'!important');
        else if(['contentFlexDirection','contentFlexWrap','contentFlexJustify','contentFlexAlign'].includes(name))contentFlex.push(({contentFlexDirection:'flex-direction',contentFlexWrap:'flex-wrap',contentFlexJustify:'justify-content',contentFlexAlign:'align-items'})[name]+':'+value+'!important');
        else if(name==='alignItems'||name==='gap'){inner.push(prop+':'+value+'!important');if(name==='gap')flex.push('--sage-columns-gap:'+value+'!important');}
        else rules.push(prop+':'+value+'!important');
        if(['width','height','minHeight','maxHeight'].includes(name))inner.push(prop+':'+(name==='width'?'100%':value)+'!important');
      }
      if(v.gridTrackRowSize!==undefined)grid.push('grid-auto-rows:'+v.gridTrackRowSize+'!important');
      if(v.gridTrackColumnSize!==undefined)grid.push('grid-auto-columns:'+v.gridTrackColumnSize+'!important');
      let part=rules.length?selector+'{'+rules.join(';')+'}':'';
      if(type.length)part+=selector+','+selector+' :where(h1,h2,h3,h4,h5,h6,p,span,a,li,blockquote,div,label,button,td,th):not(:where('+selector+' .sage-r,'+selector+' .sage-r *)){'+type.join(';')+'}';
      if(inner.length)part+=selector+'>.sage-r-body>:not(style),'+selector+'>.sage-r-body>.sage-builder-columns,'+selector+'>.sage-r-body>.sage-builder-grid{'+inner.join(';')+'}';
      if(grid.length)part+=selector+'>.sage-r-body>.sage-preview-columns:not(.sage-container-flex){'+grid.join(';')+'}';
      if(gridCells.length)part+=selector+'>.sage-r-body>.sage-preview-columns:not(.sage-container-flex)>.sage-preview-column{'+gridCells.join(';')+'}';
      if(flex.length)part+=selector+'>.sage-r-body>.sage-container-flex{'+flex.join(';')+'}';
      if(contentFlex.length)part+=selector+'>.sage-r-body>.sage-content-flex>.sage-preview-column{'+contentFlex.join(';')+'}';
      if(contentSizing.length)part+=selector+'>.sage-r-body>.sage-content-flex>.sage-preview-column>.sage-inner-preview{'+contentSizing.join(';')+'}';
      if(v.flexDirection!==undefined)part+=selector+'>.sage-r-body>.sage-container-flex>.sage-preview-column{flex:'+(['column','column-reverse'].includes(v.flexDirection)?'0 1 auto':'0 1 calc((100% - var(--sage-columns-gap,20px) * (var(--sage-container-columns,2) - 1)) * var(--sage-column-share,.5))')+'!important}';
      if(flexCells.length)part+=selector+'>.sage-r-body>.sage-container-flex>.sage-preview-column{'+flexCells.join(';')+'}';
      if(media.length)part+=selector+' :where(img,video){'+media.join(';')+'}';
      for(const dimension of ['height','minHeight','maxHeight'])if(v[dimension]!==undefined)part+=selector+'>.sage-r-body>figure img{'+dimension.replace(/[A-Z]/g,c=>'-'+c.toLowerCase())+':'+v[dimension]+'!important}';
      css+=forceDevice||device==='desktop'?part:'@media(max-width:'+bp[device]+'px){'+part+'}';
      if(forceDevice===device)break;
    }
    return css;
  }
  let sequence=0;
  function wrap(item,node,device) {
    const data=sanitize(item.sageResponsive||{});if(!data||!Object.keys(data).length)return node;
    const wrapper=document.createElement('div'),body=document.createElement('div'),style=document.createElement('style');
    const id='sage-r-editor-'+(++sequence);wrapper.className='sage-r '+id;body.className='sage-r-body';
    style.textContent=css(data,'.sage-r.'+id+'.sage-r.sage-r',device);body.append(node);wrapper.append(style,body);return wrapper;
  }
  function controls(item,{device,change,flexChild=false}) {
    const box=document.createElement('details');box.className='sage-responsive-controls';box.open=true;
    const summary=document.createElement('summary');summary.textContent='Responsividade · '+({desktop:'Desktop',tablet:'Tablet',mobile:'Celular'}[device]);box.append(summary);
    const help=document.createElement('p');help.textContent='Vazio herda do dispositivo maior ou do estilo original. Use px, %, em, rem, vw ou vh. Breakpoints deste elemento.';box.append(help);
    let data=sanitize(item.sageResponsive||{})||{};const values=data[device]||{};
    const fields=[['width','Largura'],['height','Altura'],['minWidth','Largura mínima'],['maxWidth','Largura máxima'],['minHeight','Altura mínima'],['maxHeight','Altura máxima'],['marginTop','Margem superior'],['marginRight','Margem direita'],['marginBottom','Margem inferior'],['marginLeft','Margem esquerda'],['paddingTop','Padding superior'],['paddingRight','Padding direito'],['paddingBottom','Padding inferior'],['paddingLeft','Padding esquerdo'],['fontSize','Fonte'],['lineHeight','Altura da linha', 'number'],['letterSpacing','Espaçamento das letras'],['textAlign','Alinhamento do texto',['left','center','right','justify']],['alignItems','Alinhamento dos itens',['start','center','end','stretch']],['order','Ordem visual','number'],['columns','Colunas','number'],['gap','Espaço entre colunas'],['objectFit','Ajuste da imagem',['contain','cover','fill','scale-down','none']],['hidden','Visibilidade',['false','true']]];
    fields.push(['fontWeight','Peso da fonte',['normal','bold','100','200','300','400','500','600','700','800','900']],['fontFamily','Família da fonte',['inherit','Arial, sans-serif','Georgia, serif','Verdana, sans-serif','system-ui, sans-serif']],['fontStyle','Estilo da fonte',['normal','italic']]);
    if(item.type==='columns'){const hint=document.createElement('p');hint.textContent='Flexbox externo: escolha Flexbox em Distribuição das colunas. Flexbox interno: ative Flexbox dentro das colunas. Os ajustes abaixo são independentes por dispositivo.';box.append(hint);fields.push(['flexDirection','Direção Flexbox',['row','column','row-reverse','column-reverse']],['flexWrap','Quebra de linha',['nowrap','wrap','wrap-reverse']],['justifyContent','Distribuição Flexbox',['flex-start','center','flex-end','space-between','space-around','space-evenly']],['contentFlexDirection','Direção dos elementos internos',['row','column','row-reverse','column-reverse']],['contentFlexWrap','Quebra de linha interna',['nowrap','wrap','wrap-reverse']],['contentFlexJustify','Distribuição interna',['flex-start','center','flex-end','space-between','space-around','space-evenly']],['contentFlexAlign','Alinhamento interno',['stretch','flex-start','center','flex-end']],['contentFlexGrow','Crescimento dos elementos internos (Grow)','number'],['contentFlexShrink','Redução dos elementos internos (Shrink)','number'],['contentFlexBasis','Tamanho inicial dos elementos internos (Basis)']);}
    if(['columns','grid'].includes(item.type))fields.push(['gridRowGap','Grade: espaço vertical'],['gridColumnGap','Grade: espaço horizontal'],['gridJustifyItems','Grade: alinhamento horizontal',['start','center','end','stretch']]);
    if(['columns','grid'].includes(item.type))fields.push(["gridAutoFlow","Grade: fluxo automático",["row","column","row dense","column dense"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridAlignContent","Grade: distribuição vertical",["start","center","end","stretch","space-between","space-around","space-evenly"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridJustifyContent","Grade: distribuição horizontal",["start","center","end","stretch","space-between","space-around","space-evenly"]]);
    if(item.type==='columns')fields.push(["flexAlignContent","Flexbox: distribuição das linhas",["stretch","flex-start","center","flex-end","space-between","space-around","space-evenly"]]);
    if(item.type==='columns')fields.push(["contentFlexAlignContent","Flexbox interno: distribuição das linhas",["stretch","flex-start","center","flex-end","space-between","space-around","space-evenly"]]);
    if(item.type==='columns')fields.push(["contentFlexRowGap","Flexbox interno: espaço vertical"]);
    if(item.type==='columns')fields.push(["contentFlexColumnGap","Flexbox interno: espaço horizontal"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridAutoRows","Grade: altura automática das linhas",["auto","min-content","max-content","1fr","minmax(0,1fr)"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridAutoColumns","Grade: largura automática das colunas",["auto","min-content","max-content","1fr","minmax(0,1fr)"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridRows","Grade: quantidade de linhas","number"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridAlignItems","Grade: alinhamento vertical",["start","center","end","stretch","baseline"]]);
    if(item.type==='columns')fields.push(["outerFlexRowGap","Flexbox externo: espaço vertical"]);
    if(item.type==='columns')fields.push(["outerFlexColumnGap","Flexbox externo: espaço horizontal"]);
    if(item.type==='columns')fields.push(["outerFlexAlign","Flexbox externo: alinhamento transversal",["stretch","flex-start","center","flex-end","baseline"]]);
    if(item.type==='columns')fields.push(["contentFlexMinHeight","Flexbox interno: altura mínima"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellMinHeight","Grade: altura mínima das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellPadding","Grade: espaçamento interno das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellPaddingTop","Grade: padding superior das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellPaddingRight","Grade: padding direito das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellPaddingBottom","Grade: padding inferior das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellPaddingLeft","Grade: padding esquerdo das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellMaxHeight","Grade: altura máxima das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellMinWidth","Grade: largura mínima das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellMaxWidth","Grade: largura máxima das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellAlignSelf","Grade: alinhamento vertical das células",["auto","start","end","center","stretch","baseline"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellJustifySelf","Grade: alinhamento horizontal das células",["auto","start","end","center","stretch"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellOverflow","Grade: conteúdo excedente das células",["visible","hidden","auto","clip"]]);
    if(item.type==='columns')fields.push(["flexColumnMinWidth","Flexbox externo: largura mínima das colunas"]);
    if(item.type==='columns')fields.push(["flexColumnMaxWidth","Flexbox externo: largura máxima das colunas"]);
    if(item.type==='columns')fields.push(["flexColumnMinHeight","Flexbox externo: altura mínima das colunas"]);
    if(item.type==='columns')fields.push(["flexColumnMaxHeight","Flexbox externo: altura máxima das colunas"]);
    if(item.type==='columns')fields.push(["flexColumnGrow","Flexbox externo: crescimento das colunas","number"]);
    if(item.type==='columns')fields.push(["flexColumnShrink","Flexbox externo: redução das colunas","number"]);
    if(item.type==='columns')fields.push(["flexColumnBasis","Flexbox externo: tamanho inicial das colunas"]);
    if(item.type==='columns')fields.push(["flexColumnAlignSelf","Flexbox externo: alinhamento das colunas",["auto","stretch","flex-start","center","flex-end","baseline"]]);
    if(item.type==='columns')fields.push(["flexColumnOverflow","Flexbox externo: conteúdo excedente das colunas",["visible","hidden","auto","clip"]]);
    if(item.type==='columns')fields.push(["contentFlexMaxHeight","Flexbox interno: altura máxima"]);
    if(item.type==='columns')fields.push(["contentFlexMinWidth","Flexbox interno: largura mínima"]);
    if(item.type==='columns')fields.push(["contentFlexMaxWidth","Flexbox interno: largura máxima"]);
    if(item.type==='columns')fields.push(["contentFlexOverflow","Flexbox interno: conteúdo excedente",["visible","hidden","auto","clip"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridOverflow","Grade: conteúdo excedente da grade",["visible","hidden","auto","clip"]]);
    if(item.type==='columns')fields.push(["outerFlexOverflow","Flexbox externo: conteúdo excedente do contêiner",["visible","hidden","auto","clip"]]);
    if(['columns','grid'].includes(item.type))fields.push(["gridTrackRowSize", "Grade: altura fixa das linhas automáticas"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridTrackColumnSize", "Grade: largura fixa das colunas automáticas"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellWidth", "Grade: largura das células"]);
    if(['columns','grid'].includes(item.type))fields.push(["gridCellHeight", "Grade: altura das células"]);
    if(item.type==='columns')fields.push(["flexColumnWidth", "Flexbox externo: largura das colunas"]);
    if(item.type==='columns')fields.push(["flexColumnHeight", "Flexbox externo: altura das colunas"]);
    if(item.type==='columns')fields.push(["contentFlexWidth", "Flexbox interno: largura"]);
    if(item.type==='columns')fields.push(["contentFlexHeight", "Flexbox interno: altura"]);
    if(item.type==='columns')fields.push(["gridCellRadius", "Grade: célula — cantos arredondados"]);
    if(item.type==='columns')fields.push(["gridCellBorderWidth", "Grade: célula — espessura da borda"]);
    if(item.type==='columns')fields.push(["gridCellBorderStyle", "Grade: célula — estilo da borda", ["none", "solid", "dashed", "dotted", "double"]]);
    if(item.type==='columns')fields.push(["gridCellBoxSizing", "Grade: célula — modelo de caixa", ["border-box", "content-box"]]);
    if(item.type==='columns')fields.push(["gridCellOverflowX", "Grade: célula — excedente horizontal", ["visible", "hidden", "auto", "scroll", "clip"]]);
    if(item.type==='columns')fields.push(["gridCellOverflowY", "Grade: célula — excedente vertical", ["visible", "hidden", "auto", "scroll", "clip"]]);
    if(item.type==='columns')fields.push(["gridCellWordBreak", "Grade: célula — quebra de palavras", ["normal", "break-all", "keep-all"]]);
    if(item.type==='columns')fields.push(["gridCellOverflowWrap", "Grade: célula — quebra de texto", ["normal", "break-word", "anywhere"]]);
    if(item.type==='columns')fields.push(["flexColumnRadius", "Flexbox: coluna — cantos arredondados"]);
    if(item.type==='columns')fields.push(["flexColumnBorderWidth", "Flexbox: coluna — espessura da borda"]);
    if(item.type==='columns')fields.push(["flexColumnBorderStyle", "Flexbox: coluna — estilo da borda", ["none", "solid", "dashed", "dotted", "double"]]);
    if(item.type==='columns')fields.push(["flexColumnBoxSizing", "Flexbox: coluna — modelo de caixa", ["border-box", "content-box"]]);
    if(item.type==='columns')fields.push(["flexColumnOverflowX", "Flexbox: coluna — excedente horizontal", ["visible", "hidden", "auto", "scroll", "clip"]]);
    if(item.type==='columns')fields.push(["flexColumnOverflowY", "Flexbox: coluna — excedente vertical", ["visible", "hidden", "auto", "scroll", "clip"]]);
    if(item.type==='columns')fields.push(["flexColumnWordBreak", "Flexbox: coluna — quebra de palavras", ["normal", "break-all", "keep-all"]]);
    if(item.type==='columns')fields.push(["flexColumnOverflowWrap", "Flexbox: coluna — quebra de texto", ["normal", "break-word", "anywhere"]]);
    if(item.type==='columns')fields.push(["contentFlexPaddingTop", "Flexbox interno: padding superior"]);
    if(item.type==='columns')fields.push(["contentFlexPaddingRight", "Flexbox interno: padding direito"]);
    if(item.type==='columns')fields.push(["contentFlexPaddingBottom", "Flexbox interno: padding inferior"]);
    if(item.type==='columns')fields.push(["contentFlexPaddingLeft", "Flexbox interno: padding esquerdo"]);
    if(item.type==='columns')fields.push(["contentFlexBoxSizing", "Flexbox interno: modelo de caixa", ["border-box", "content-box"]]);
    if(item.type==='columns')fields.push(["contentFlexOverflowX", "Flexbox interno: excedente horizontal", ["visible", "hidden", "auto", "scroll", "clip"]]);
    if(item.type==='columns')fields.push(["contentFlexOverflowY", "Flexbox interno: excedente vertical", ["visible", "hidden", "auto", "scroll", "clip"]]);
    if(item.type==='columns')fields.push(["contentFlexWordBreak", "Flexbox interno: quebra de palavras", ["normal", "break-all", "keep-all"]]);
    if(item.type==='columns')fields.push(["contentFlexOverflowWrap", "Flexbox interno: quebra de texto", ["normal", "break-word", "anywhere"]]);
    if(item.type==='columns')fields.push(["gridCellBackgroundColor", "Grade: célula — cor de fundo (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["gridCellBorderColor", "Grade: célula — cor da borda (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["gridCellTextColor", "Grade: célula — cor do texto (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["gridCellTextAlign", "Grade: célula — alinhamento do texto", ["start", "end", "left", "right", "center", "justify"]]);
    if(item.type==='columns')fields.push(["gridCellWhiteSpace", "Grade: célula — espaços e quebras", ["normal", "nowrap", "pre", "pre-wrap", "pre-line", "break-spaces"]]);
    if(item.type==='columns')fields.push(["gridCellTextTransform", "Grade: célula — capitalização", ["none", "uppercase", "lowercase", "capitalize"]]);
    if(item.type==='columns')fields.push(["gridCellTextDecoration", "Grade: célula — decoração do texto", ["none", "underline", "overline", "line-through"]]);
    if(item.type==='columns')fields.push(["gridCellAspectRatio", "Grade: célula — proporção", ["auto", "1 / 1", "4 / 3", "3 / 2", "16 / 9", "9 / 16", "2 / 1"]]);
    if(item.type==='columns')fields.push(["flexColumnBackgroundColor", "Flexbox: coluna — cor de fundo (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["flexColumnBorderColor", "Flexbox: coluna — cor da borda (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["flexColumnTextColor", "Flexbox: coluna — cor do texto (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["flexColumnTextAlign", "Flexbox: coluna — alinhamento do texto", ["start", "end", "left", "right", "center", "justify"]]);
    if(item.type==='columns')fields.push(["flexColumnWhiteSpace", "Flexbox: coluna — espaços e quebras", ["normal", "nowrap", "pre", "pre-wrap", "pre-line", "break-spaces"]]);
    if(item.type==='columns')fields.push(["flexColumnTextTransform", "Flexbox: coluna — capitalização", ["none", "uppercase", "lowercase", "capitalize"]]);
    if(item.type==='columns')fields.push(["flexColumnTextDecoration", "Flexbox: coluna — decoração do texto", ["none", "underline", "overline", "line-through"]]);
    if(item.type==='columns')fields.push(["flexColumnAspectRatio", "Flexbox: coluna — proporção", ["auto", "1 / 1", "4 / 3", "3 / 2", "16 / 9", "9 / 16", "2 / 1"]]);
    if(item.type==='columns')fields.push(["contentFlexBackgroundColor", "Flexbox interno — cor de fundo (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["contentFlexBorderColor", "Flexbox interno — cor da borda (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["contentFlexTextColor", "Flexbox interno — cor do texto (#RRGGBB)"]);
    if(item.type==='columns')fields.push(["contentFlexTextAlign", "Flexbox interno — alinhamento do texto", ["start", "end", "left", "right", "center", "justify"]]);
    if(item.type==='columns')fields.push(["contentFlexWhiteSpace", "Flexbox interno — espaços e quebras", ["normal", "nowrap", "pre", "pre-wrap", "pre-line", "break-spaces"]]);
    if(item.type==='columns')fields.push(["contentFlexTextTransform", "Flexbox interno — capitalização", ["none", "uppercase", "lowercase", "capitalize"]]);
    if(item.type==='columns')fields.push(["contentFlexTextDecoration", "Flexbox interno — decoração do texto", ["none", "underline", "overline", "line-through"]]);
    if(item.type==='columns')fields.push(["contentFlexAspectRatio", "Flexbox interno — proporção", ["auto", "1 / 1", "4 / 3", "3 / 2", "16 / 9", "9 / 16", "2 / 1"]]);
    if(item.type==='columns')fields.push(["gridCellIsolation", "Grade: célula — isolamento de empilhamento", ["auto", "isolate"]]);
    if(flexChild)fields.push(['flexItemGrow','Grow individual','number'],['flexItemShrink','Shrink individual','number'],['flexItemBasis','Basis individual'],['flexItemAlign','Alinhamento individual',['auto','stretch','flex-start','center','flex-end','baseline']]);
    const filterLabel=document.createElement('label');filterLabel.textContent='Buscar controle responsivo';
    const filter=document.createElement('input');filter.type='search';filter.placeholder='Ex.: Grade, Flexbox, margem';filterLabel.append(filter);box.append(filterLabel);
    const fieldLabels=[];const normalizeSearch=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
    const onlyLabel=document.createElement('label'),only=document.createElement('input');only.type='checkbox';onlyLabel.append(only,document.createTextNode(' Mostrar apenas ajustes próprios deste dispositivo'));box.append(onlyLabel);
    const count=document.createElement('p');count.setAttribute('aria-live','polite');box.append(count);
    function refreshFilter(){const q=normalizeSearch(filter.value.trim());let visible=0;for(const [label,title,key] of fieldLabels){label.hidden=(!!q&&!normalizeSearch(title+' '+key).includes(q))||(only.checked&&!Object.prototype.hasOwnProperty.call(data[device]||{},key));if(!label.hidden)visible++;}count.textContent=visible+' de '+fieldLabels.length+' controles visíveis';}
    filter.addEventListener('input',refreshFilter);only.addEventListener('change',refreshFilter);
    const clearSearch=document.createElement('button');clearSearch.type='button';clearSearch.textContent='Limpar filtros';clearSearch.onclick=()=>{filter.value='';only.checked=false;refreshFilter();};box.append(clearSearch);
    const copyBox=document.createElement('fieldset'),legend=document.createElement('legend');legend.textContent='Copiar ajustes entre dispositivos';copyBox.append(legend);
    const sourceLabel=document.createElement('label');sourceLabel.textContent='Copiar de';const source=document.createElement('select');for(const d of devices.filter(d=>d!==device)){const o=document.createElement('option');o.value=d;o.textContent=({desktop:'Desktop',tablet:'Tablet',mobile:'Celular'})[d];source.append(o);}sourceLabel.append(source);copyBox.append(sourceLabel);
    const resolvedLabel=document.createElement('label'),resolved=document.createElement('input');resolved.type='checkbox';resolvedLabel.append(resolved,document.createTextNode(' Incluir valores herdados'));copyBox.append(resolvedLabel);
    const replaceLabel=document.createElement('label'),replace=document.createElement('input');replace.type='checkbox';replaceLabel.append(replace,document.createTextNode(' Substituir ajustes atuais (em vez de mesclar)'));copyBox.append(replaceLabel);
    const copyButton=document.createElement('button');copyButton.type='button';copyButton.textContent='Copiar para este dispositivo';copyButton.onclick=()=>{const next=transfer(data,source.value,device,{resolved:resolved.checked,replace:replace.checked});if(!next)return;if(replace.checked&&!global.confirm('Substituir os ajustes próprios deste dispositivo?'))return;data=next;change(next);};copyBox.append(copyButton);box.append(copyBox);
    const previous=devices.indexOf(device)>0?effective(data,devices[devices.indexOf(device)-1]):{};
    for(const [key,title,kind]of fields) {
      if(['columns','gap','alignItems'].includes(key)&&!['columns','grid'].includes(item.type))continue;
      if(key==='objectFit'&&!['image','gallery','sitelogo','pro-gallery','carousel','hotspot','imagecompare'].includes(item.type))continue;
      if(['columns','gap','alignItems'].includes(key)&&!['columns','grid'].includes(item.type))continue;
      if(key==='objectFit'&&!['image','gallery','sitelogo','pro-gallery','carousel','hotspot','imagecompare'].includes(item.type))continue;
      const label=document.createElement('label');label.textContent=title;
      const input=document.createElement(Array.isArray(kind)?'select':'input');input.dataset.responsiveField=key;
      if(Array.isArray(kind)){for(const value of ['',...kind]){const opt=document.createElement('option');opt.value=value;opt.textContent=value===''?'Herdar':key==='hidden'?(value==='true'?'Ocultar':'Mostrar'):value;input.append(opt);}}
      else{input.type=kind||'text';if(kind==='number')input.step=["lineHeight","contentFlexGrow","contentFlexShrink","flexItemGrow","flexItemShrink","flexColumnGrow","flexColumnShrink"].includes(key)?'0.1':'1';if(["contentFlexGrow","contentFlexShrink","flexItemGrow","flexItemShrink","flexColumnGrow","flexColumnShrink"].includes(key)){input.min='0';input.max='100';}input.placeholder=kind==='number'?'Herdar':/Color$/.test(key)?'Ex.: #336699':'Ex.: 24px';}
      input.value=values[key]===undefined?'':String(values[key]);
      if(previous[key]!==undefined){const inherited=document.createElement('small');inherited.textContent='Herdado: '+String(previous[key]);label.append(inherited);}
      fieldLabels.push([label,title,key]);
      input.oninput=()=>input.setCustomValidity('');
      input.onchange=()=>{const next=JSON.parse(JSON.stringify(data));next[device]={...(next[device]||{})};
        if(input.value==='')delete next[device][key];else next[device][key]=key==='hidden'?input.value==='true':kind==='number'?Number(input.value):input.value.trim();
        if(!sanitize(next)){input.setCustomValidity('Valor inválido. Verifique a unidade e o intervalo.');input.reportValidity();return;}
        input.setCustomValidity('');data=next;refreshFilter();change(next);};label.append(input);box.append(label);
    }
    refreshFilter();
    for(const key of ['tablet','mobile']){
      const label=document.createElement('label');label.textContent='Breakpoint '+key+' (px)';const input=document.createElement('input');input.type='number';input.dataset.responsiveBreakpoint=key;input.value=(data.breakpoints||{tablet:1024,mobile:767})[key];
      input.onchange=()=>{const next=JSON.parse(JSON.stringify(data));next.breakpoints={tablet:1024,mobile:767,...next.breakpoints,[key]:Number(input.value)};if(!sanitize(next)){input.setCustomValidity('Celular: mínimo 320; tablet: 481–2400 e maior que celular.');input.reportValidity();return;}input.setCustomValidity('');data=next;change(next);};label.append(input);box.append(label);
    }
    const reset=document.createElement('button');reset.type='button';reset.textContent='Limpar ajustes deste dispositivo';reset.onclick=()=>{const next={...data};delete next[device];data=next;change(next);};box.append(reset);return box;
  }
  global.SageResponsive=Object.freeze({sanitize,strip,effective,transfer,css,wrap,controls});
})(typeof window==='undefined'?globalThis:window);
