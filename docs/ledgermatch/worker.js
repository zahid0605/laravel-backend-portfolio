let runtime;
async function initialize(){
  if(runtime) return runtime;
  importScripts('https://cdn.jsdelivr.net/pyodide/v0.29.1/full/pyodide.js');
  const py=await loadPyodide({indexURL:'https://cdn.jsdelivr.net/pyodide/v0.29.1/full/'});
  const response=await fetch('./reconcile.py');
  if(!response.ok)throw Error('Could not load Python application.');
  await py.runPythonAsync(await response.text());
  runtime=py;return runtime;
}
self.onmessage=async ({data})=>{
  try{
    const py=await initialize();
    py.globals.set('invoices_input',data.invoices_csv);
    py.globals.set('payments_input',data.payments_csv);
    try {
      const result=await py.runPythonAsync('import json\njson.dumps(reconcile(invoices_input, payments_input))');
      self.postMessage({ok:true,result:JSON.parse(result)});
    } catch(error) {
      const match=String(error).match(/InputError: ([^\n]+)/);
      self.postMessage({ok:false,error:match?match[1]:'Please check CSV columns, identifiers and amounts.'});
    } finally {
      py.globals.delete('invoices_input');py.globals.delete('payments_input');
    }
  }catch {self.postMessage({ok:false,error:'The Python runtime could not load. Check your internet connection and try again.'});}
};
