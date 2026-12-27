                                                                                    
                                                 
                         
                                                          
                                                                
 
const categories = ['billing', 'delivery', 'technical', 'account', 'general'];
const priorities = ['high', 'normal', 'low'];
const guidance                          = {
  billing: 'Check the invoice, payment history and refund policy before replying.',
  delivery: 'Check order status, shipment tracking and promised delivery date.',
  technical: 'Request steps to reproduce, environment details and relevant logs.',
  account: 'Verify the requester through the approved account recovery process.',
  general: 'Review the request and confirm the appropriate team and next step.'
};
export function validateTicket(input         )         {
  if (typeof input !== 'string' || input.trim().length < 10 || input.trim().length > 2000)
    throw new Error('Enter a ticket between 10 and 2,000 characters.');
  return input.trim();
}
export function ruleTriage(input         )         {
  const ticket = validateTicket(input);
  const groups                       = [
    ['billing', /\b(refund|invoice|payment|charged|billing|receipt|overcharge)\b/i],
    ['delivery', /\b(shipping|shipment|delivery|delivered|parcel|tracking|package)\b/i],
    ['technical', /\b(error|crash|bug|broken|outage|api|server|not working)\b/i],
    ['account', /\b(login|password|account|locked|sign in|access)\b/i]
  ];
  const matches = groups.filter(([,regex]) => regex.test(ticket));
  const category = matches[0]?.[0] ?? 'general';
  const priority = /\b(urgent|outage|fraud|security|hacked|unauthorized|all users|data loss|duplicate charge)\b/i.test(ticket) ? 'high'
    : /\b(question|how do|information|suggestion)\b/i.test(ticket) ? 'low' : 'normal';
  return {category, priority, summary: ticket.replace(/\s+/g,' ').slice(0,200),
    nextStep: guidance[category], needsReview: true, mode:'rules'};
}
export const schema = {type:'object',additionalProperties:false,required:['category','priority','summary','nextStep'],
  properties:{category:{type:'string',enum:categories}, priority:{type:'string',enum:priorities},
  summary:{type:'string',maxLength:200},nextStep:{type:'string',maxLength:300}}};
export function normalizeModel(value         )         {
  if (!value || typeof value !== 'object' || Array.isArray(value)) throw new Error('Invalid model response');
  const v = value                          ;
  if (typeof v.category !== 'string' || !categories.includes(v.category) ||
      typeof v.priority !== 'string' || !priorities.includes(v.priority) ||
      typeof v.summary !== 'string' || !v.summary.trim() || v.summary.length>200 ||
      typeof v.nextStep !== 'string' || !v.nextStep.trim() || v.nextStep.length>300)
    throw new Error('Invalid model response');
  return {category:v.category            ,priority:v.priority            ,summary:v.summary,
    nextStep:v.nextStep,needsReview:true,mode:'llm'};
}
export async function classify(ticket         , model                                  )                  {
  const validated = validateTicket(ticket);
  const baseline = ruleTriage(validated);
  if (!model) return baseline;
  try {
    const result = normalizeModel(await model(validated));
    // Never lower a rule-based emergency flag. Always require a human review.
    if (baseline.priority === 'high') result.priority = 'high';
    return result;
  } catch { return baseline; }
}
