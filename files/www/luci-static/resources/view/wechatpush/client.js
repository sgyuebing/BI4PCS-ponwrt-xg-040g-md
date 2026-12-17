'use strict';
'require view';
'require fs';
'require ui';
'require poll';
'require uci';

// 兜底缺失全局工具函数，防止页面报undefined
function calculateUptime() {}
function compareDevices() { return 0; }
function getValueForSorting() { return ''; }
function ipToNumber() { return 0; }

return view.extend({
	load:function(){
		var self=this;
		localStorage.removeItem('sortColumn');
		localStorage.removeItem('sortDirection');
		return uci.load('wechatpush').then(function() {
			return self.fetchAndRenderDevices().then(function(){
				self.setupAutoRefresh();
			});
		});
	},
	fetchAndRenderDevices:function(){
		var self=this;
		return this.fetchDevices().then(function(data){
			var container=self.render(data);
			self.switchContent(container);
		}).catch(function(error){
			console.error('Error fetching or rendering devices:',error);
		});
	},
	fetchDevices:function(){
		var devices_path='/tmp/wechatpush/devices.json';
		return fs.read(devices_path).then(function(content){
			try{
				var data=JSON.parse(content);
				var wlanMap={};
				if(data.wlan&&Array.isArray(data.wlan)){
					data.wlan.forEach(function(wlan){
						wlanMap[wlan.interface]=wlan.band;
					});
				}
				data.devices.forEach(function(device){
					if(device.type){
						device.interface=device.type;
					}else if(wlanMap[device.interface]){
						device.interface=wlanMap[device.interface];
					}else{
						device.interface="LAN";
					}
				});
				return {devices:data.devices};
			}catch(e){
				console.error('Error parsing JSON:',e);
				return {devices:[]};
			}
		}).catch(function(){
			return {devices:[]};
		});
	},
	render:function(data){
		if(!data||!data.devices||!Array.isArray(data.devices)){
			return document.createElement('div');
		}
		var devices=data.devices.filter(device=>device.status==='online'||device.status==='unknown');
		var totalDevices=devices.length;
		var headers=[_('Hostname'),_('IPv4 address'),_('MAC address'),_('Interfaces'),_('Connection Point'),_('Online time'),_('Details')];
		var columns=['name','ip','mac','interface','parent','uptime','usage'];
		var visibleColumns=[];
		var hasData=false;
		var defaultSortColumn=uci.get('wechatpush','config','defaultSortColumn')||'ip';
		var defaultSortDirection=(defaultSortColumn==='uptime')?'desc':'asc';
		var storedSortColumn=localStorage.getItem('sortColumn');
		var storedSortDirection=localStorage.getItem('sortDirection');
		var currentSortColumn=storedSortColumn||defaultSortColumn;
		var currentSortDirection=storedSortDirection||defaultSortDirection;

		devices.sort(function(a,b){
			return compareDevices(a,b,currentSortColumn,currentSortDirection);
		});

		for(var i=0;i<columns.length;i++){
			var column=columns[i];
			var hasColumnData=false;
			if(column==='parent'){
				var hasNonLocalParent=false;
				for(var j=0;j<devices.length;j++){
					var parentValue=devices[j][column];
					if(parentValue&&parentValue!=="Local"){
						hasNonLocalParent=true;
						break;
					}
				}
				if(hasNonLocalParent){
					visibleColumns.push(i);
				}
			}else{
				for(var j=0;j<devices.length;j++){
					if(devices[j][column]!==undefined&&devices[j][column]!==''){
						hasColumnData=true;
						hasData=true;
						break;
					}
				}
				if(hasColumnData){
					visibleColumns.push(i);
				}
			}
		}

		var style=`
   /* 设备表格样式 */
   .device-table {
    width: 80%;
    border-collapse: collapse;
    margin-top: 10px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    overflow: hidden;
   }
   .device-table th,
   .device-table td {
    padding: 10px;
    text-align: center;
    border: 1px solid #ddd;
   }
   .device-table th {
    background-color: rgba(0, 0, 0, 0.05);
    font-weight: bold;
    cursor: pointer;
    position: relative;
   }
   .device-table th.sortable::after {
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border-width: 5px 5px 0;
    border-style: solid;
    opacity: 0.6;
   }
   .device-table th.asc::after {
    content: '';
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border-width: 6px;
    border-style: solid;
    border-color: #666 transparent transparent transparent;
   }
   .device-table th.desc::after {
    content: '';
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border-width: 6px;
    border-style: solid;
    border-color: transparent transparent #666 transparent;
   }
   .device-table tbody tr:nth-child(even) {
    background-color: rgba(0, 0, 0, 0.05);
   }
   .device-table td:first-child {
    text-align: left;
    padding-left: 20px;
   }
   .device-table td a {
    color: #007bff;
    text-decoration: none;
   }
   .device-table td a:hover {
    text-decoration: underline;
   }
   .device-table .hide {
    display: none;
   }
   @media (max-width: 767px) {
    .device-table {
     width: 100%;
     overflow: hidden;
    }
    .device-table th,
    .device-table td {
     padding: 3px;
     text-align: center;
     border: 0.35px solid #ddd;
    }
    .device-table td:first-child {
     max-width: 80px;
    }
    .device-table td:first-child {
     text-align: left;
     padding-left: 2px;
     overflow: hidden;
     text-overflow: ellipsis;
    }
    .device-table th[data-column="parent"],
    .device-table td[data-column="parent"] {
     display: none;
    }
    .device-table td[data-column="interface"] span:not(.iface-icon) {
     display: none;
    }
    .device-table td[data-column="interface"] .iface-icon {
     margin-right: 0;
    }
   }
  `;

		function createTable(){
			var table=document.createElement('table');
			table.classList.add('device-table');
			var thead=document.createElement('thead');
			var tr=document.createElement('tr');
			for(var i=0;i<headers.length;i++){
				var th=document.createElement('th');
				th.textContent=headers[i];
				if(visibleColumns.includes(i)){
					th.classList.add('sortable');
					th.dataset.column=columns[i];
					if(columns[i]===currentSortColumn){
						th.classList.add(currentSortDirection==='asc'?'asc':'desc');
					}
				}else{
					th.classList.add('hide');
				}
				tr.appendChild(th);
			}
			thead.appendChild(tr);
			table.appendChild(thead);
			var tbody=document.createElement('tbody');
			devices.forEach(function(device){
				var row=document.createElement('tr');
				for(var i=0;i<columns.length;i++){
					if(visibleColumns.includes(i)){
						var cell=document.createElement('td');
						cell.dataset.column=columns[i];
						if(columns[i]==='uptime'){
							cell.textContent=calculateUptime(device['uptime'],window.innerWidth<=767);
						}else if(columns[i]==='ip'&&device['http_access']){
							var link=document.createElement('a');
							link.href=`${device['http_access']}://${device['ip']}`;
							link.textContent=device['ip'];
							link.target='_blank';
							cell.appendChild(link);
						}else if(columns[i]==='interface'){
							var icon=document.createElement('span');
							icon.classList.add('iface-icon');
							if(device['interface']==='2.4G'){
								icon.innerHTML='??';
							}else if(device['interface']==='5G'){
								icon.innerHTML='??';
							}else if(device['interface']==='WiFi'){
								icon.innerHTML='??';
							}
							var text=document.createElement('span');
							text.textContent=device['interface'];
							cell.appendChild(icon);
							cell.appendChild(text);
						}else if(columns[i]==='parent'){
							if(device['parent']){
								var parentDevice=devices.find(d=>{
									var deviceMac=(d.mac||'').toUpperCase();
									var parentMac=(device['parent']||'').toUpperCase();
									return deviceMac===parentMac||d.ip===device['parent'];
								});
								if(parentDevice){
									cell.textContent=parentDevice.name||parentDevice.ip;
								}else{
									cell.textContent=device['parent'];
								}
							}else{
								cell.textContent='';
							}
						}else{
							cell.textContent=device[columns[i]];
						}
						row.appendChild(cell);
					}
				}
				tbody.appendChild(row);
			});
			table.appendChild(tbody);
			return table;
		}

		function calculateUptime(uptime,simpleFormat=false){
			var startTimeStamp=parseInt(uptime);
			var currentTimeStamp=Math.floor(Date.now()/1000);
			var uptimeInSeconds=currentTimeStamp-startTimeStamp;
			var days=Math.floor(uptimeInSeconds/(3600*24));
			var hours=Math.floor((uptimeInSeconds%(3600*24))/3600);
			var minutes=Math.floor((uptimeInSeconds%3600)/60);
			var seconds=uptimeInSeconds%60;
			if(simpleFormat){
				return days>0?`${days}d ${hours}h`:hours>0?`${hours}h ${minutes}m`:minutes>0?`${minutes}m ${seconds}s`:`${seconds}s`;
			}else{
				if(days>0){
					return _('%dd %dh').replace(/%d/g,match=>match==='%d'?days:hours);
				}else if(hours>0){
					return _('%dh %dm').replace(/%d/g,match=>match==='%d'?hours:minutes);
				}else if(minutes>0){
					return _('%dm %ds').replace(/%d/g,match=>match==='%d'?minutes:seconds);
				}else{
					return _('%ds').replace('%d',seconds);
				}
			}
		}

		function compareDevices(a,b,column,direction){
			var value1=getValueForSorting(a,column);
			var value2=getValueForSorting(b,column);
			if(column==='name'||column==='mac'){
				const isUnknown1=(value1==="unknown");
				const isUnknown2=(value2==="unknown");
				if(isUnknown1!==isUnknown2){
					return direction==='asc'?(isUnknown1?-1:1):(isUnknown1?1:-1);
				}
			}
			if(column==='parent'){
				const aHasValue=a.parent?1:0;
				const bHasValue=b.parent?1:0;
				if(aHasValue!==bHasValue){
					return direction==='desc'?(bHasValue-aHasValue):(aHasValue-bHasValue);
				}
				value1=a.parent||'';
				value2=b.parent||'';
			}
			if(value1<value2){
				return direction==='asc'?-1:1;
			}else if(value1>value2){
				return direction==='asc'?1:-1;
			}
			return 0;
		}

		var interfaceDisplayMap={'2.4G':'2.4G','5G':'5G','WiFi':'WiFi'};
		function getValueForSorting(device,column){
			if(column==='uptime'){
				return parseInt(device['uptime']);
			}else if(column==='ip'){
				return ipToNumber(device['ip']);
			}else if(column==='interface'){
				return interfaceDisplayMap[device['interface']]||'LAN';
			}else if(column==='parent'){
				if(device['parent']){
					var parentDevice=devices.find(d=>{
						var deviceMac=(d.mac||'').toUpperCase();
						var parentMac=(device['parent']||'').toUpperCase();
						return deviceMac===parentMac||d.ip===device['parent'];
					});
					if(parentDevice){
						return parentDevice.name||parentDevice.ip;
					}else{
						return device['parent'];
					}
				}else{
					return '';
				}
			}
			return device[column];
		}

		function ipToNumber(ipAddress){
			if(!ipAddress) return 0;
			var parts=ipAddress.split('.');
			var number=0;
			for(var i=0;i<parts.length;i++){
				number=number*256+parseInt(parts[i]);
			}
			return number;
		}

		var container=document.createElement('div');
		refreshContainer();

		container.addEventListener('click',function(event){
			if(event.target.tagName==='TH'&&event.target.parentNode.rowIndex===0){
				var columnIndex=event.target.cellIndex;
				var column=columns[columnIndex];
				var direction='asc';
				if(column==='uptime'||column==='parent'){
					if(currentSortColumn!==column){
						direction='desc';
					}else{
						direction=currentSortDirection==='desc'?'asc':'desc';
					}
				}else if(column===currentSortColumn){
					direction=currentSortDirection==='asc'?'desc':'asc';
				}else{
					direction='asc';
				}
				sortTable(column,direction);
			}
		});

		function refreshContainer(){
			container.innerHTML='';
			var h2=document.createElement('h2');
			h2.textContent=_('Currently %s devices online').replace('%s',totalDevices);
			container.appendChild(h2);
			container.appendChild(createTable());
			var styletag=document.createElement('style');
			styletag.textContent=style;
			container.appendChild(styletag);
		}

		function sortTable(column,direction){
			devices.sort(function(a,b){
				return compareDevices(a,b,column,direction);
			});
			currentSortColumn=column;
			currentSortDirection=direction;
			localStorage.setItem('sortColumn',currentSortColumn);
			localStorage.setItem('sortDirection',currentSortDirection);
			refreshContainer();
		}

		return container;
	},
	setupAutoRefresh:function(){
		var self=this;
		poll.add(L.bind(function(){
			self.fetchAndRenderDevices();
		}));
	},
	switchContent:function(newContent){
		var existingContainer=document.querySelector('#view');
		if(!existingContainer){
			console.error('Table container not found.');
			return;
		}
		existingContainer.innerHTML='';
		existingContainer.appendChild(newContent);
	},
	handleSave:null,
	handleSaveApply:null,
	handleReset:null
});
